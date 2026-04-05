<?php

namespace Database\Factories;

use App\Modules\Plans\Models\Plan;
use App\Modules\Subscriptions\Models\Subscription;
use App\Models\User;
use App\Shared\Enums\Currency;
use App\Shared\Enums\SubscriptionStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Subscription>
 */
class SubscriptionFactory extends Factory
{
    protected $model = Subscription::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'plan_id' => Plan::factory(),
            'currency' => Currency::USD,
            'unit_amount' => '29.99',
            'status' => SubscriptionStatus::Active,
            'trial_ends_at' => null,
            'current_period_start' => now(),
            'current_period_end' => now()->addMonth(),
            'grace_period_ends_at' => null,
            'canceled_at' => null,
        ];
    }

    public function trialing(): static
    {
        return $this->state(fn () => [
            'status' => SubscriptionStatus::Trialing,
            'trial_ends_at' => now()->addDays(7),
            'current_period_start' => null,
            'current_period_end' => null,
        ]);
    }

    public function pastDue(): static
    {
        return $this->state(fn () => [
            'status' => SubscriptionStatus::PastDue,
            'grace_period_ends_at' => now()->addDays(3),
        ]);
    }
}
