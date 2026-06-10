<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\EmailCampaign\StoreEmailCampaignRequest;
use App\Http\Resources\EmailCampaignResource;
use App\Models\EmailCampaign;
use App\Services\EmailCampaignService;
use Illuminate\Http\JsonResponse;

class EmailCampaignController extends Controller
{
    public function store(StoreEmailCampaignRequest $request, EmailCampaignService $service): JsonResponse
    {
        $isUpdating = $request->filled('id');
        $campaign = $service->save($request->validated());

        return (new EmailCampaignResource($campaign))
            ->response()
            ->setStatusCode($isUpdating ? 200 : 201);
    }

    public function show(EmailCampaign $emailCampaign): EmailCampaignResource
    {
        return new EmailCampaignResource($emailCampaign);
    }

    public function dispatch(EmailCampaign $emailCampaign, EmailCampaignService $service): EmailCampaignResource
    {
        return new EmailCampaignResource($service->dispatch($emailCampaign));
    }

    public function retry(EmailCampaign $emailCampaign, EmailCampaignService $service): EmailCampaignResource
    {
        return new EmailCampaignResource($service->retry($emailCampaign));
    }
}
