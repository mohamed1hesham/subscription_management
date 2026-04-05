<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlanApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_a_plan_with_multi_currency_prices(): void
    {
        $response = $this->postJson('/api/v1/plans', [
            'name' => 'Pro',
            'billing_cycle' => 'monthly',
            'trial_days' => 14,
            'prices' => [
                ['currency' => 'USD', 'amount' => '29.99'],
                ['currency' => 'AED', 'amount' => '110.00'],
                ['currency' => 'EGP', 'amount' => '900.00'],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Pro')
            ->assertJsonPath('data.billing_cycle', 'monthly')
            ->assertJsonPath('data.trial_days', 14)
            ->assertJsonCount(3, 'data.prices');
    }

    public function test_it_lists_plans(): void
    {
        $this->postJson('/api/v1/plans', [
            'name' => 'Basic',
            'billing_cycle' => 'yearly',
            'trial_days' => 0,
            'prices' => [['currency' => 'USD', 'amount' => '99.00']],
        ])->assertCreated();

        $this->getJson('/api/v1/plans')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }
}
