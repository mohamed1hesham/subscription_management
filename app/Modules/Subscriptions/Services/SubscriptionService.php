<?php

namespace App\Modules\Subscriptions\Services;

use App\Models\User;
use App\Modules\Plans\Models\Plan;
use App\Modules\Subscriptions\Models\Subscription;
use App\Modules\Subscriptions\Support\BillingPeriodCalculator;
use App\Shared\Enums\Currency;
use App\Shared\Enums\SubscriptionStatus;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubscriptionService
{
    public function __construct(
        private BillingPeriodCalculator $periodCalculator,
    ) {}

    public function subscribe(User $user, Plan $plan, Currency $currency, ?Carbon $at = null): Subscription
    {
        $at ??= Carbon::now();

        if (! $plan->is_active) {
            throw ValidationException::withMessages(['plan_id' => ['Plan is not active.']]);
        }

        $price = $plan->findPriceByCurrency($currency->value);
        if (! $price) {
            throw ValidationException::withMessages(['currency' => ['No price for this currency on the selected plan.']]);
        }

        return DB::transaction(function () use ($user, $plan, $currency, $price, $at) {
            if ($plan->trial_days > 0) {
                $trialEnds = $at->copy()->addDays($plan->trial_days);

                return Subscription::query()->create([
                    'user_id' => $user->id,
                    'plan_id' => $plan->id,
                    'currency' => $currency,
                    'unit_amount' => $price->amount,
                    'status' => SubscriptionStatus::Trialing,
                    'trial_ends_at' => $trialEnds,
                    'current_period_start' => null,
                    'current_period_end' => null,
                    'grace_period_ends_at' => null,
                    'canceled_at' => null,
                ]);
            }

            $periodEnd = $this->periodCalculator->periodEndAfter($at, $plan->billing_cycle);

            return Subscription::query()->create([
                'user_id' => $user->id,
                'plan_id' => $plan->id,
                'currency' => $currency,
                'unit_amount' => $price->amount,
                'status' => SubscriptionStatus::Active,
                'trial_ends_at' => null,
                'current_period_start' => $at,
                'current_period_end' => $periodEnd,
                'grace_period_ends_at' => null,
                'canceled_at' => null,
            ]);
        });
    }

    public function cancel(Subscription $subscription, ?Carbon $at = null): Subscription
    {
        $at ??= Carbon::now();

        return DB::transaction(function () use ($subscription, $at) {
            $sub = Subscription::query()->lockForUpdate()->findOrFail($subscription->id);

            if ($sub->status === SubscriptionStatus::Canceled) {
                return $sub;
            }

            $sub->update([
                'status' => SubscriptionStatus::Canceled,
                'canceled_at' => $at,
                'grace_period_ends_at' => null,
            ]);

            return $sub->fresh();
        });
    }
}
