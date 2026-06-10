<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\IndexCustomerRequest;
use App\Http\Requests\Customer\StoreCustomerRequest;
use App\Http\Requests\Customer\UpdateCustomerTouchpointsRequest;
use App\Http\Requests\Customer\UpdateCustomerRequest;
use App\Http\Requests\Customer\UpdateCustomerTierRequest;
use App\Http\Resources\CskhCustomerResource;
use App\Models\Customer;
use App\Services\CustomerProfileService;
use App\Services\CustomerQueryService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CustomerController extends Controller
{
    public function index(IndexCustomerRequest $request, CustomerQueryService $service): AnonymousResourceCollection
    {
        return CskhCustomerResource::collection($service->paginate($request->validated()));
    }

    public function store(StoreCustomerRequest $request, CustomerProfileService $service): CskhCustomerResource
    {
        $customer = $service->create($request->validated());

        return new CskhCustomerResource($service->loadFigmaProfile($customer));
    }

    public function show(Customer $customer, CustomerProfileService $service): CskhCustomerResource
    {
        return new CskhCustomerResource($service->loadFigmaProfile($customer));
    }

    public function update(
        UpdateCustomerRequest $request,
        Customer $customer,
        CustomerProfileService $service
    ): CskhCustomerResource {
        $customer = $service->update($customer, $request->validated());

        return new CskhCustomerResource($customer);
    }

    public function updateTouchpoints(
        UpdateCustomerTouchpointsRequest $request,
        Customer $customer,
        CustomerProfileService $service
    ): CskhCustomerResource {
        return new CskhCustomerResource($service->updateTouchpoints($customer, $request->validated()));
    }

    public function updateTier(
        UpdateCustomerTierRequest $request,
        Customer $customer,
        CustomerProfileService $service
    ): CskhCustomerResource {
        return new CskhCustomerResource(
            $service->updateTier($customer, $request->validated('tier'))
        );
    }

    public function destroy(Customer $customer, CustomerProfileService $service): JsonResponse
    {
        $service->delete($customer);

        return ApiResponse::message('Xóa khách hàng thành công.');
    }

}
