<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\TierConfig\StoreTierConfigRequest;
use App\Http\Resources\TierConfigResource;
use App\Services\TierService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class TierConfigController extends Controller
{
    public function show(TierService $service): TierConfigResource
    {
        return new TierConfigResource($service->activeConfig());
    }

    public function store(StoreTierConfigRequest $request, TierService $service): TierConfigResource
    {
        return new TierConfigResource($service->store($request->validated()));
    }

    public function update(StoreTierConfigRequest $request, TierService $service): JsonResponse
    {
        return (new TierConfigResource($service->store($request->validated())))
            ->response()
            ->setStatusCode(200);
    }

    public function recalculate(TierService $service): JsonResponse
    {
        $updated = $service->recalculateAll();

        return ApiResponse::message('Da tinh lai TGC Credit.', 200, [
            'updated' => $updated,
        ]);
    }
}
