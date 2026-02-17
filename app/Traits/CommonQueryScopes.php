<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;

trait CommonQueryScopes
{
    public function scopeFilterByDate(Builder $query, ?string $from = null, ?string $to = null): Builder
    {
        if ($from) {
            $query->whereDate('date', '>=', $from);
        }

        if ($to) {
            $query->whereDate('date', '<=', $to);
        }

        return $query;
    }

    public function scopeSearchByTitle(Builder $query, ?string $search = null): Builder
    {
        if ($search) {
            $query->where('title', 'like', "%{$search}%");
        }

        return $query;
    }
}

