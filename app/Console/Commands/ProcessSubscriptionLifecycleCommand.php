<?php

namespace App\Console\Commands;

use App\Modules\Subscriptions\Services\SubscriptionLifecycleService;
use Illuminate\Console\Command;

class ProcessSubscriptionLifecycleCommand extends Command
{
    protected $signature = 'subscriptions:process-lifecycle';

    protected $description = 'Expire trials (→ active) and cancel subscriptions past the grace period';

    public function handle(SubscriptionLifecycleService $lifecycle): int
    {
        $trials = $lifecycle->processExpiredTrials();
        $grace = $lifecycle->processExpiredGracePeriods();
        $this->components->info("Trials closed: {$trials}; grace cancellations: {$grace}");

        return self::SUCCESS;
    }
}
