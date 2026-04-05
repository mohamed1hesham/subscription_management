<?php

namespace App\Modules\Subscriptions\Services;

use App\Modules\Subscriptions\Models\Subscription;
use App\Modules\Subscriptions\Support\BillingPeriodCalculator;
use App\Shared\Enums\SubscriptionStatus;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class SubscriptionLifecycleService
{
    public function __construct(
        private BillingPeriodCalculator $periodCalculator,
    ) {}

    /**
     * Expired trials become active; first billing period starts now.
     */
    public function processExpiredTrials(?Carbon $now = null): int
    {
        $now ??= Carbon::now();

        $ids = Subscription::query()
            ->where('status', SubscriptionStatus::Trialing)
            ->where('trial_ends_at', '<=', $now)
            ->pluck('id');

        $count = 0;
        foreach ($ids as $id) {
            DB::transaction(function () use ($id, $now, &$count) {
                $sub = Subscription::query()->lockForUpdate()->find($id);
                if (! $sub || $sub->status !== SubscriptionStatus::Trialing) {
                    return;
                }
                if ($sub->trial_ends_at === null || $sub->trial_ends_at->isFuture()) {
                    return;
                }

                $sub->load('plan');
                $periodEnd = $this->periodCalculator->periodEndAfter($now, $sub->plan->billing_cycle);

                $sub->update([
                    'status' => SubscriptionStatus::Active,
                    'trial_ends_at' => null,
                    'current_period_start' => $now,
                    'current_period_end' => $periodEnd,
                    'grace_period_ends_at' => null,
                ]);
                $count++;
            });
        }

        return $count;
    }

    /**
     * Past-due subscriptions whose grace window ended are canceled.
     */
    public function processExpiredGracePeriods(?Carbon $now = null): int
    {
        $now ??= Carbon::now();

        $ids = Subscription::query()
            ->where('status', SubscriptionStatus::PastDue)
            ->where('grace_period_ends_at', '<=', $now)
            ->pluck('id');

        $count = 0;
        foreach ($ids as $id) {
            DB::transaction(function () use ($id, $now, &$count) {
                $sub = Subscription::query()->lockForUpdate()->find($id);
                if (! $sub || $sub->status !== SubscriptionStatus::PastDue) {
                    return;
                }
                if ($sub->grace_period_ends_at === null || $sub->grace_period_ends_at->isFuture()) {
                    return;
                }

                $sub->update([
                    'status' => SubscriptionStatus::Canceled,
                    'canceled_at' => $now,
                    'grace_period_ends_at' => null,
                ]);
                $count++;
            });
        }

        return $count;
    }
}
