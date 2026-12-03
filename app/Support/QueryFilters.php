<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

final class QueryFilters
{
    public static function dateRules(Request $request): array
    {
        return [
            'from' => 'nullable|date_format:Y-m-d',
            'to' => $request->filled('from')
                ? 'nullable|date_format:Y-m-d|after_or_equal:from'
                : 'nullable|date_format:Y-m-d',
        ];
    }

    public static function dates(Builder $query, array $filters): Builder
    {
        return $query
            ->when(isset($filters['from']), fn ($q) => $q->whereDate('created_at', '>=', $filters['from']))
            ->when(isset($filters['to']), fn ($q) => $q->whereDate('created_at', '<=', $filters['to']));
    }

    public static function exact(Builder $query, array $filters, array $columns): Builder
    {
        // Only explicitly mapped columns can be used in queries.
        foreach ($columns as $key => $column) {
            if (isset($filters[$key])) {
                $query->where($column, $filters[$key]);
            }
        }

        return $query;
    }
}
