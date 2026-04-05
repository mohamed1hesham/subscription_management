<?php

namespace App\Modules\Plans\Services;

use App\Modules\Plans\Models\Plan;
use App\Shared\Enums\BillingCycle;
use App\Shared\Enums\Currency;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PlanManagementService
{
    public function listActive(): Collection
    {
        return Plan::query()->where('is_active', true)->with('prices')->orderBy('name')->get();
    }

    public function listAll(): Collection
    {
        return Plan::query()->with('prices')->orderBy('name')->get();
    }

    public function find(int $id): ?Plan
    {
        return Plan::query()->with('prices')->find($id);
    }

    /**
     * @param  array<int, array{currency: string, amount: string}>  $prices
     */
    public function create(string $name, BillingCycle $billingCycle, int $trialDays, array $prices): Plan
    {
        $this->assertPricesValid($prices);

        return DB::transaction(function () use ($name, $billingCycle, $trialDays, $prices) {
            $plan = Plan::query()->create([
                'name' => $name,
                'slug' => $this->uniqueSlugFromName($name),
                'billing_cycle' => $billingCycle,
                'trial_days' => $trialDays,
                'is_active' => true,
            ]);

            $this->syncPrices($plan, $prices);

            return $plan->load('prices');
        });
    }

    /**
     * @param  array<int, array{currency: string, amount: string}>|null  $prices
     */
    public function update(Plan $plan, ?string $name = null, ?BillingCycle $billingCycle = null, ?int $trialDays = null, ?bool $isActive = null, ?array $prices = null): Plan
    {
        if ($prices !== null) {
            $this->assertPricesValid($prices);
        }

        return DB::transaction(function () use ($plan, $name, $billingCycle, $trialDays, $isActive, $prices) {
            $updates = array_filter([
                'name' => $name,
                'billing_cycle' => $billingCycle,
                'trial_days' => $trialDays,
                'is_active' => $isActive,
            ], fn ($v) => $v !== null);

            if ($name !== null) {
                $updates['slug'] = $this->uniqueSlugFromName($name, $plan->id);
            }

            if ($updates !== []) {
                $plan->update($updates);
            }

            if ($prices !== null) {
                $plan->prices()->delete();
                $this->syncPrices($plan, $prices);
            }

            return $plan->fresh(['prices']);
        });
    }

    public function delete(Plan $plan): void
    {
        $plan->delete();
    }

    private function uniqueSlugFromName(string $name, ?int $ignorePlanId = null): string
    {
        $base = Str::slug($name) ?: 'plan';
        $slug = $base;
        $n = 1;

        while (Plan::query()->where('slug', $slug)->when($ignorePlanId, fn ($q) => $q->where('id', '!=', $ignorePlanId))->exists()) {
            $slug = $base.'-'.$n++;
        }

        return $slug;
    }

    /**
     * @param  array<int, array{currency: string, amount: string}>  $prices
     */
    private function assertPricesValid(array $prices): void
    {
        if ($prices === []) {
            throw ValidationException::withMessages(['prices' => ['At least one price is required.']]);
        }

        $currencies = [];
        foreach ($prices as $row) {
            $code = strtoupper($row['currency']);
            if (! Currency::tryFrom($code)) {
                throw ValidationException::withMessages(['prices' => ["Invalid currency: {$code}"]]);
            }
            if (isset($currencies[$code])) {
                throw ValidationException::withMessages(['prices' => ["Duplicate currency: {$code}"]]);
            }
            $currencies[$code] = true;
        }
    }

    /**
     * @param  array<int, array{currency: string, amount: string}>  $prices
     */
    private function syncPrices(Plan $plan, array $prices): void
    {
        foreach ($prices as $row) {
            $plan->prices()->create([
                'currency' => Currency::from(strtoupper($row['currency'])),
                'amount' => $row['amount'],
            ]);
        }
    }
}
