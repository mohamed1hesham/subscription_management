<?php

namespace App\Modules\Subscriptions\Services;

use App\Modules\Subscriptions\Models\Subscription;
use App\Shared\Enums\SubscriptionStatus;

class SubscriptionAccessService
{
    /**
     * During grace (past_due), access stays until grace_period_ends_at (exclusive of moment job cancels).
     */
    public function hasAccess(Subscription $subscription): bool
    {
        return match ($subscription->status) {
            SubscriptionStatus::Trialing, SubscriptionStatus::Active => true,
            SubscriptionStatus::PastDue => $subscription->grace_period_ends_at !== null
                && $subscription->grace_period_ends_at->isFuture(),
            SubscriptionStatus::Canceled => false,
        };
    }
}
