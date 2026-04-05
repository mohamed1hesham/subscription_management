<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Plans\Models\Plan;
use App\Modules\Subscriptions\Models\Subscription;
use App\Modules\Subscriptions\Services\SubscriptionLifecycleService;
use App\Shared\Enums\Currency;
use App\Shared\Enums\SubscriptionStatus;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubscriptionLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_subscribe_starts_trial_when_plan_has_trial_days(): void
    {
        $user = User::factory()->create();
        $plan = Plan::factory()->monthly()->withTrial(7)->create();
        $plan->prices()->create(['currency' => Currency::USD, 'amount' => '19.00']);

        $res = $this->postJson("/api/v1/users/{$user->id}/subscriptions", [
            'plan_id' => $plan->id,
            'currency' => 'USD',
        ]);

        $res->assertCreated()
            ->assertJsonPath('data.status', 'trialing')
            ->assertJsonPath('data.has_access', true);
    }

    public function test_subscribe_without_trial_is_active_immediately(): void
    {
        $user = User::factory()->create();
        $plan = Plan::factory()->monthly()->create(['trial_days' => 0]);
        $plan->prices()->create(['currency' => Currency::USD, 'amount' => '19.00']);

        $res = $this->postJson("/api/v1/users/{$user->id}/subscriptions", [
            'plan_id' => $plan->id,
            'currency' => 'USD',
        ]);

        $res->assertCreated()
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.has_access', true);
    }

    public function test_payment_failure_moves_to_past_due_and_keeps_access_during_grace(): void
    {
        config(['subscription.grace_period_days' => 3]);

        $user = User::factory()->create();
        $plan = Plan::factory()->monthly()->create(['trial_days' => 0]);
        $plan->prices()->create(['currency' => Currency::USD, 'amount' => '19.00']);

        $subId = $this->postJson("/api/v1/users/{$user->id}/subscriptions", [
            'plan_id' => $plan->id,
            'currency' => 'USD',
        ])->json('data.id');

        Carbon::setTestNow(Carbon::parse('2026-04-01 12:00:00'));

        $res = $this->postJson("/api/v1/subscriptions/{$subId}/payments/failure");

        $res->assertOk()
            ->assertJsonPath('data.status', 'past_due')
            ->assertJsonPath('data.has_access', true);
    }

    public function test_daily_job_expires_trials_and_grace_periods(): void
    {
        config(['subscription.grace_period_days' => 3]);

        $lifecycle = app(SubscriptionLifecycleService::class);

        $user = User::factory()->create();
        $plan = Plan::factory()->monthly()->withTrial(1)->create();
        $plan->prices()->create(['currency' => Currency::USD, 'amount' => '10.00']);

        Carbon::setTestNow('2026-04-01 00:00:00');
        $this->postJson("/api/v1/users/{$user->id}/subscriptions", [
            'plan_id' => $plan->id,
            'currency' => 'USD',
        ])->assertCreated();

        Carbon::setTestNow('2026-04-03 00:00:00');
        $this->assertSame(1, $lifecycle->processExpiredTrials());

        $sub = Subscription::query()->first();
        $this->assertSame(SubscriptionStatus::Active, $sub->status);
        $this->assertNotNull($sub->current_period_end);

        Carbon::setTestNow('2026-04-03 12:00:00');
        $this->postJson("/api/v1/subscriptions/{$sub->id}/payments/failure")->assertOk();

        $sub->refresh();
        $this->assertSame(SubscriptionStatus::PastDue, $sub->status);

        Carbon::setTestNow('2026-04-07 01:00:00');
        $this->assertSame(1, $lifecycle->processExpiredGracePeriods());

        $sub->refresh();
        $this->assertSame(SubscriptionStatus::Canceled, $sub->status);
    }

    public function test_payment_success_from_past_due_restores_active(): void
    {
        $user = User::factory()->create();
        $plan = Plan::factory()->monthly()->create(['trial_days' => 0]);
        $plan->prices()->create(['currency' => Currency::USD, 'amount' => '10.00']);

        $subId = $this->postJson("/api/v1/users/{$user->id}/subscriptions", [
            'plan_id' => $plan->id,
            'currency' => 'USD',
        ])->json('data.id');

        $this->postJson("/api/v1/subscriptions/{$subId}/payments/failure")->assertOk();
        $this->postJson("/api/v1/subscriptions/{$subId}/payments/success")->assertOk()
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.has_access', true);
    }
}
