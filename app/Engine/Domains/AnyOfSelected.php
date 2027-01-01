<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use Illuminate\Contracts\Database\Query\Expression;
use Illuminate\Database\Grammar;
use Illuminate\Database\Query\Builder;
use Override;

/**
 * The condition that a column holds one of what a query selects, asked of the database once as an array.
 */
final readonly class AnyOfSelected implements Expression
{
    public function __construct(private string $column, private Builder $selected) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function getValue(Grammar $grammar): string
    {
        $column = $grammar->wrap($this->column);

        return "{$column} = any(array({$this->selected->toSql()}))";
    }
}
