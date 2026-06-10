<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Carbon\Carbon;

class AuthController extends Controller
{
    private int $tokenTtlSeconds = 7200;

    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'identifier' => 'required|string',
            'password' => 'required|string',
        ]);

        $identifier = $request->input('identifier');
        $password = $request->input('password');
        $ip = $request->ip() ?? '0.0.0.0';

        $user = User::where('email', $identifier)->orWhere('name', $identifier)->first();

        if (!$user || !Hash::check($password, $user->password)) {
            $this->recordFailedAttempt($identifier, $ip);
            return ApiResponse::error('Tài khoản hoặc mật khẩu không chính xác.', 'UNAUTHENTICATED', 401);
        }

        $this->resetFailedAttempts($identifier, $ip);
        $token = $this->issueToken($user);
        $risk = $this->evaluateRisk($user, $identifier, $ip);

        return ApiResponse::success([
            'token' => $token,
            'token_type' => 'Bearer',
            'expires_at' => Carbon::now()->addSeconds($this->tokenTtlSeconds)->toISOString(),
            'user' => ['id' => $user->id, 'email' => $user->email, 'name' => $user->name, 'role' => $user->role],
            'risk' => $risk,
        ], 200);
    }

    public function register(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|unique:users,name',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = User::create([
            'name' => $request->input('name'),
            'email' => $request->input('email'),
            'password' => Hash::make($request->input('password')),
            'role' => 'cskh',
        ]);

        $token = $this->issueToken($user);

        return ApiResponse::success([
            'token' => $token,
            'token_type' => 'Bearer',
            'expires_at' => Carbon::now()->addSeconds($this->tokenTtlSeconds)->toISOString(),
            'user' => ['id' => $user->id, 'email' => $user->email, 'name' => $user->name, 'role' => $user->role],
            'risk' => ['score' => 10, 'level' => 'low', 'reasons' => ['Đăng ký tài khoản mới.']],
        ], 201);
    }

    public function logout(Request $request): JsonResponse
    {
        return ApiResponse::message('Đăng xuất thành công.', 200);
    }

    private function issueToken(User $user): string
    {
        $payload = [
            'sub' => $user->id,
            'email' => $user->email,
            'role' => $user->role ?? 'cskh',
            'jti' => Str::uuid(),
            'iat' => Carbon::now()->timestamp,
            'exp' => Carbon::now()->addSeconds($this->tokenTtlSeconds)->timestamp,
        ];

        return $this->createJwt($payload);
    }

    private function createJwt(array $payload): string
    {
        $header = json_encode(['alg' => 'HS256', 'typ' => 'JWT']);
        $payload = json_encode($payload);
        
        $headerB64 = rtrim(strtr(base64_encode($header), '+/', '-_'), '=');
        $payloadB64 = rtrim(strtr(base64_encode($payload), '+/', '-_'), '=');
        
        $secret = config('app.key');
        if (str_starts_with($secret, 'base64:')) {
            $secret = base64_decode(substr($secret, 7));
        }
        
        $signature = hash_hmac('sha256', "$headerB64.$payloadB64", $secret, true);
        $signatureB64 = rtrim(strtr(base64_encode($signature), '+/', '-_'), '=');
        
        return "$headerB64.$payloadB64.$signatureB64";
    }

    private function recordFailedAttempt(string $identifier, string $ip): void
    {
        $key = sprintf('login:failed:%s:%s', md5(strtolower($identifier)), md5($ip));
        $attempts = cache()->get($key, 0);
        cache()->put($key, $attempts + 1, now()->addMinutes(15));
    }

    private function resetFailedAttempts(string $identifier, string $ip): void
    {
        $key = sprintf('login:failed:%s:%s', md5(strtolower($identifier)), md5($ip));
        cache()->forget($key);
    }

    private function evaluateRisk(User $user, string $identifier, string $ip): array
    {
        $score = 10;
        $reasons = [];
        
        $lastIpKey = sprintf('login:last_ip:%s', $user->id);
        $previousIp = cache()->get($lastIpKey);
        
        if ($previousIp && $previousIp !== $ip) {
            $score += 40;
            $reasons[] = 'IP đăng nhập không giống lần trước.';
        }
        
        $attemptKey = sprintf('login:failed:%s:%s', md5(strtolower($identifier)), md5($ip));
        $attempts = cache()->get($attemptKey, 0);
        if ($attempts >= 3) {
            $score += 30;
            $reasons[] = 'Tần suất đăng nhập cao.';
        }
        
        if (!$previousIp) {
            $score += 10;
            $reasons[] = 'Lần đăng nhập đầu tiên.';
        }
        
        if (empty($reasons)) {
            $reasons[] = 'Đăng nhập bình thường.';
        }
        
        cache()->put($lastIpKey, $ip, now()->addDays(30));
        
        return [
            'score' => min($score, 100),
            'level' => $score >= 60 ? 'high' : ($score >= 35 ? 'medium' : 'low'),
            'reasons' => $reasons,
        ];
    }
}
