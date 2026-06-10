<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Insight\StoreInsightRequest;
use App\Http\Requests\Insight\UpdateInsightRequest;
use App\Http\Resources\CskhInsightResource;
use App\Models\Customer;
use App\Models\CustomerInsight;
use App\Services\InsightService;
use App\Support\ApiResponse;
use App\Support\Constants\InsightSource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class InsightController extends Controller
{
    public function sources(): JsonResponse
    {
        return ApiResponse::success([
            'data' => collect(InsightSource::labels())
                ->map(fn (string $label, string $value) => compact('value', 'label'))
                ->values(),
        ]);
    }

    public function index(Customer $customer, InsightService $service): AnonymousResourceCollection
    {
        return CskhInsightResource::collection($service->list($customer));
    }

    public function store(
        StoreInsightRequest $request,
        Customer $customer,
        InsightService $service
    ): CskhInsightResource {
        return new CskhInsightResource($service->create($customer, $request->validated()));
    }

    public function update(
        UpdateInsightRequest $request,
        CustomerInsight $insight,
        InsightService $service
    ): CskhInsightResource {
        return new CskhInsightResource($service->update($insight, $request->validated()));
    }

    public function destroy(CustomerInsight $insight, InsightService $service): JsonResponse
    {
        $service->delete($insight);

        return ApiResponse::message('Da xoa ghi nhan insight.');
    }
}
