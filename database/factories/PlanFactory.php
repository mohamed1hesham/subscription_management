<?php

namespace Database\Factories;

use App\Modules\Plans\Models\Plan;
use App\Shared\Enums\BillingCycle;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Plan>
 */
class PlanFactory extends Factory
{
    protected $model = Plan::class;

    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(1, 99999),
            'billing_cycle' => fake()->randomElement(BillingCycle::cases()),
            'trial_days' => 0,
            'is_active' => true,
        ];
    }

    public function withTrial(int $days = 14): static
    {
        return $this->state(fn () => ['trial_days' => $days]);
    }

    public function monthly(): static
    {
        return $this->state(fn () => ['billing_cycle' => BillingCycle::Monthly]);
    }
}
