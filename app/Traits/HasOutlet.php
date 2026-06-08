<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;

trait HasOutlet
{
    /**
     * Boot the trait.
     * Automatically applies a global scope to filter by outlet_id.
     */
    protected static function bootHasOutlet()
    {
        static::addGlobalScope('outlet', function (Builder $builder) {
            if (session()->has('active_outlet_id')) {
                $builder->where('outlet_id', session('active_outlet_id'));
            } elseif (auth()->check() && !auth()->user()->hasRole('Owner')) {
                // If not owner and no session, filter by user's assigned outlet if applicable
                // This is a safety fallback
                $builder->where('outlet_id', auth()->user()->outlet_id);
            }
        });

        static::creating(function ($model) {
            if (session()->has('active_outlet_id') && !isset($model->outlet_id)) {
                $model->outlet_id = session('active_outlet_id');
            }
        });
    }

    /**
     * Scope to bypass the global outlet filter (e.g., for Owners).
     */
    public function scopeAllOutlets($query)
    {
        return $query->withoutGlobalScope('outlet');
    }
}
