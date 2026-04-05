<?php

namespace App\Modules\Plans\Models;

use App\Shared\Enums\BillingCycle;
use Database\Factories\PlanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'slug', 'billing_cycle', 'trial_days', 'is_active'])]
class Plan extends Model
{
    /** @use HasFactory<PlanFactory> */
    use HasFactory;

    protected static function newFactory(): PlanFactory
    {
        return PlanFactory::new();
    }
    protected function casts(): array
    {
        return [
            'billing_cycle' => BillingCycle::class,
            'trial_days' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function prices(): HasMany
    {
        return $this->hasMany(PlanPrice::class);
    }

    public function findPriceByCurrency(string $currency): ?PlanPrice
    {
        return $this->prices()->where('currency', $currency)->first();
    }
}
