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
use Illuminate\Http\Request;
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

    public function storeBooking(Request $request, Customer $customer): CskhCustomerResource
    {
        $validated = $request->validate([
            'booking_date' => ['required', 'date'],
            'booking_time' => ['nullable', 'date_format:H:i'],
            'guests' => ['required', 'integer', 'min:1'],
            'amount' => ['required', 'numeric', 'min:0'],
            'status' => ['required', 'in:pending,confirmed,completed,cancelled,no_show'],
            'notes' => ['nullable', 'string'],
            'menu_items' => ['required', 'array', 'min:1'],
            'menu_items.*.name' => ['required', 'string'],
            'menu_items.*.price' => ['required', 'numeric', 'min:0'],
            'menu_items.*.quantity' => ['required', 'integer', 'min:1'],
        ]);

        $notes = $validated['notes'] ?? collect($validated['menu_items'])
            ->map(fn (array $item) => sprintf(
                '%dx %s (%s đ)',
                $item['quantity'], 
                $item['name'], 
                number_format($item['price'], 0, '.', '.'),
            ))
            ->join('; ');

        $booking = $customer->bookings()->create([
            'booking_date' => $validated['booking_date'],
            'booking_time' => $validated['booking_time'] ?? null,
            'guests' => $validated['guests'],
            'amount' => $validated['amount'],
            'notes' => $notes,
            'status' => $validated['status'],
            'menu_items' => $validated['menu_items'],
        ]);

        $customer->load([
            'profile',
            'metric',
            'processTracking',
            'outcome',
            'preferenceTags',
            'bookings' => fn ($bookingQuery) => $bookingQuery->latest('booking_date')->latest('id'),
            'bookings.venue',
            'bookings.cskhActions',
            'bookings.outcome',
            'timelines' => fn ($timeline) => $timeline->latest('event_at')->latest('id'),
            'insights' => fn ($insight) => $insight->latest('recorded_at')->latest('id'),
            'insights.recordedBy',
            'insights.tags',
        ]);

        return new CskhCustomerResource($customer);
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
