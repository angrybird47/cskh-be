<?php

namespace App\Exceptions;

use App\Support\ApiResponse;
use App\Support\Constants\ApiErrorCode;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * The list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        $this->renderable(function (ApiException $e) {
            return ApiResponse::error($e->getMessage(), $e->errorCode(), $e->statusCode());
        });

        $this->renderable(function (AuthenticationException $e, $request) {
            if ($this->shouldRenderJson($request)) {
                return ApiResponse::error(
                    'Vui lòng đăng nhập để tiếp tục.',
                    ApiErrorCode::UNAUTHENTICATED,
                    401
                );
            }
        });

        $this->renderable(function (AuthorizationException $e, $request) {
            if ($this->shouldRenderJson($request)) {
                return ApiResponse::error(
                    'Bạn không có quyền thực hiện thao tác này.',
                    ApiErrorCode::FORBIDDEN,
                    403
                );
            }
        });

        $this->renderable(function (NotFoundHttpException $e, $request) {
            if ($this->shouldRenderJson($request)) {
                return ApiResponse::error(
                    'Không tìm thấy dữ liệu.',
                    ApiErrorCode::NOT_FOUND,
                    404
                );
            }
        });

        $this->renderable(function (ModelNotFoundException $e, $request) {
            if ($this->shouldRenderJson($request)) {
                return ApiResponse::error(
                    'Không tìm thấy dữ liệu.',
                    ApiErrorCode::NOT_FOUND,
                    404
                );
            }
        });

        $this->renderable(function (MethodNotAllowedHttpException $e, $request) {
            if ($this->shouldRenderJson($request)) {
                return ApiResponse::error(
                    'Phương thức yêu cầu không được hỗ trợ.',
                    ApiErrorCode::METHOD_NOT_ALLOWED,
                    405
                );
            }
        });

        $this->renderable(function (TooManyRequestsHttpException $e, $request) {
            if ($this->shouldRenderJson($request)) {
                return ApiResponse::error(
                    'Bạn thao tác quá nhanh. Vui lòng thử lại sau.',
                    ApiErrorCode::TOO_MANY_REQUESTS,
                    429
                );
            }
        });

        $this->reportable(function (Throwable $e) {
            //
        });
    }

    protected function invalidJson($request, ValidationException $exception): JsonResponse
    {
        return ApiResponse::validation($exception->errors(), status: $exception->status);
    }

    public function render($request, Throwable $e)
    {
        if ($this->shouldRenderJson($request) && ! $this->isKnownHttpException($e)) {
            return ApiResponse::error(
                'Hệ thống đang gặp sự cố. Vui lòng thử lại sau.',
                ApiErrorCode::SERVER_ERROR,
                500
            );
        }

        return parent::render($request, $e);
    }

    private function shouldRenderJson($request): bool
    {
        return $request->expectsJson() || $request->is('api/*');
    }

    private function isKnownHttpException(Throwable $e): bool
    {
        return $e instanceof ApiException
            || $e instanceof AuthenticationException
            || $e instanceof AuthorizationException
            || $e instanceof ValidationException
            || $e instanceof ModelNotFoundException
            || $e instanceof HttpExceptionInterface;
    }
}
