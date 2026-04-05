<?php

namespace App\Modules\Subscriptions\Http\Controllers;

use App\Models\User;
use App\Modules\Plans\Models\Plan;
use App\Modules\Subscriptions\Http\Requests\StoreSubscriptionRequest;
use App\Modules\Subscriptions\Http\Resources\SubscriptionResource;
use App\Modules\Subscriptions\Models\Subscription;
use App\Modules\Subscriptions\Services\SubscriptionBillingService;
use App\Modules\Subscriptions\Services\SubscriptionService;
use App\Shared\Enums\Currency;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class SubscriptionController
{
    public function __construct(
        private SubscriptionService $subscriptions,
        private SubscriptionBillingService $billing,
    ) {}

    public function index(User $user): AnonymousResourceCollection
    {
        $items = $user->subscriptions()->with('plan.prices')->orderByDesc('id')->get();

        return SubscriptionResource::collection($items);
    }

    public function store(StoreSubscriptionRequest $request, User $user): SubscriptionResource
    {
        $plan = Plan::query()->with('prices')->findOrFail($request->validated('plan_id'));
        $currency = Currency::from($request->validated('currency'));

        $subscription = $this->subscriptions->subscribe($user, $plan, $currency);
        $subscription->load('plan.prices');

        return new SubscriptionResource($subscription);
    }

    public function show(Subscription $subscription): SubscriptionResource
    {
        $subscription->load('plan.prices');

        return new SubscriptionResource($subscription);
    }

    public function cancel(Subscription $subscription): SubscriptionResource
    {
        $updated = $this->subscriptions->cancel($subscription);
        $updated->load('plan.prices');

        return new SubscriptionResource($updated);
    }

    public function paymentSuccess(Subscription $subscription): SubscriptionResource
    {
        $updated = $this->billing->recordPaymentSuccess($subscription);
        $updated->load('plan.prices');

        return new SubscriptionResource($updated);
    }

    public function paymentFailure(Subscription $subscription): SubscriptionResource
    {
        $updated = $this->billing->recordPaymentFailure($subscription);
        $updated->load('plan.prices');

        return new SubscriptionResource($updated);
    }
}
