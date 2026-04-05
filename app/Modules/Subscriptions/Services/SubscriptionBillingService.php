<?php

namespace App\Modules\Subscriptions\Services;

use App\Modules\Subscriptions\Models\Subscription;
use App\Modules\Subscriptions\Support\BillingPeriodCalculator;
use App\Shared\Enums\SubscriptionStatus;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubscriptionBillingService
{
    public function __construct(
        private BillingPeriodCalculator $periodCalculator,
    ) {}

    public function recordPaymentSuccess(Subscription $subscription, ?Carbon $at = null): Subscription
    {
        $at ??= Carbon::now();

        return DB::transaction(function () use ($subscription, $at) {
            $sub = Subscription::query()->lockForUpdate()->findOrFail($subscription->id);

            if ($sub->status === SubscriptionStatus::Canceled) {
                throw ValidationException::withMessages(['subscription' => ['Canceled subscriptions cannot accept payments.']]);
            }

            $sub->load('plan');

            if ($sub->status === SubscriptionStatus::PastDue) {
                $periodEnd = $this->periodCalculator->periodEndAfter($at, $sub->plan->billing_cycle);
                $sub->update([
                    'status' => SubscriptionStatus::Active,
                    'current_period_start' => $at,
                    'current_period_end' => $periodEnd,
                    'grace_period_ends_at' => null,
                ]);

                return $sub->fresh();
            }

            if ($sub->status === SubscriptionStatus::Active) {
                $periodEnd = $this->periodCalculator->periodEndAfter($at, $sub->plan->billing_cycle);
                $sub->update([
                    'current_period_start' => $at,
                    'current_period_end' => $periodEnd,
                    'grace_period_ends_at' => null,
                ]);

                return $sub->fresh();
            }

            if ($sub->status === SubscriptionStatus::Trialing) {
                throw ValidationException::withMessages(['subscription' => ['Use trial completion or wait for trial to end before recording renewal payment.']]);
            }

            throw ValidationException::withMessages(['subscription' => ['Payment cannot be applied in the current state.']]);
        });
    }

    public function recordPaymentFailure(Subscription $subscription, ?Carbon $at = null): Subscription
    {
        $at ??= Carbon::now();
        $graceDays = (int) config('subscription.grace_period_days', 3);

        return DB::transaction(function () use ($subscription, $at, $graceDays) {
            $sub = Subscription::query()->lockForUpdate()->findOrFail($subscription->id);

            if ($sub->status === SubscriptionStatus::Canceled) {
                throw ValidationException::withMessages(['subscription' => ['Canceled subscriptions cannot fail payment.']]);
            }

            if ($sub->status === SubscriptionStatus::PastDue) {
                $sub->update([
                    'grace_period_ends_at' => $at->copy()->addDays($graceDays),
                ]);

                return $sub->fresh();
            }

            if (in_array($sub->status, [SubscriptionStatus::Active, SubscriptionStatus::Trialing], true)) {
                $sub->update([
                    'status' => SubscriptionStatus::PastDue,
                    'grace_period_ends_at' => $at->copy()->addDays($graceDays),
                ]);

                return $sub->fresh();
            }

            throw ValidationException::withMessages(['subscription' => ['Payment failure cannot be applied in the current state.']]);
        });
    }
}
