<?php

declare(strict_types=1);

namespace App\Services\QueryBuilder\Contracts;

use Illuminate\Database\Eloquent\Builder;

interface FilterInterface
{
    /**
     * Determine if this filter supports the given specification.
     */
    public function supports(mixed $spec): bool;

    /**
     * Apply filter to the query.
     */
    public function apply(Builder $query, string $column, mixed $spec, mixed $value): void;
}
