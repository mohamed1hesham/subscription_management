<?php

namespace App\Modules\Plans\Http\Controllers;

use App\Modules\Plans\Http\Requests\StorePlanRequest;
use App\Modules\Plans\Http\Requests\UpdatePlanRequest;
use App\Modules\Plans\Http\Resources\PlanResource;
use App\Modules\Plans\Models\Plan;
use App\Modules\Plans\Services\PlanManagementService;
use App\Shared\Enums\BillingCycle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class PlanController
{
    public function __construct(
        private PlanManagementService $plans,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $onlyActive = $request->boolean('active_only');
        $collection = $onlyActive ? $this->plans->listActive() : $this->plans->listAll();

        return PlanResource::collection($collection);
    }

    public function store(StorePlanRequest $request): PlanResource
    {
        $plan = $this->plans->create(
            $request->validated('name'),
            $request->enum('billing_cycle', BillingCycle::class),
            (int) $request->validated('trial_days'),
            $request->validated('prices'),
        );
        
        return new PlanResource($plan);
    }

    public function show(Plan $plan): PlanResource
    {
        $plan->load('prices');

        return new PlanResource($plan);
    }

    public function update(UpdatePlanRequest $request, Plan $plan): PlanResource
    {
        $data = $request->validated();
        $billingCycle = isset($data['billing_cycle'])
            ? BillingCycle::from($data['billing_cycle'])
            : null;

        $updated = $this->plans->update(
            $plan,
            name: $data['name'] ?? null,
            billingCycle: $billingCycle,
            trialDays: isset($data['trial_days']) ? (int) $data['trial_days'] : null,
            isActive: $data['is_active'] ?? null,
            prices: $data['prices'] ?? null,
        );

        return new PlanResource($updated);
    }

    public function destroy(Plan $plan): Response|JsonResponse
    {
        $this->plans->delete($plan);

        return response()->noContent();
    }
}
