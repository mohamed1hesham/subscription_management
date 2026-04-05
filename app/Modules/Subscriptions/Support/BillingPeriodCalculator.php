<?php

namespace App\Modules\Subscriptions\Support;

use App\Shared\Enums\BillingCycle;
use Carbon\Carbon;
use Carbon\CarbonInterface;

class BillingPeriodCalculator
{
    public function periodEndAfter(CarbonInterface $start, BillingCycle $cycle): Carbon
    {
        return match ($cycle) {
            BillingCycle::Monthly => $start->copy()->addMonth(),
            BillingCycle::Yearly => $start->copy()->addYear(),
        };
    }
}
