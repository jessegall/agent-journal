<?php

declare(strict_types=1);

use Illuminate\Support\Collection;
use Illuminate\Database\Eloquent\Builder;
use PhpOption\Option;

function rejects(Option $option, Collection $collection, Builder $query, callable $predicate): void
{
    $option->reject(static fn (string $value): bool => $value === 'a');
    $option->reject($predicate);
    $option->reject('a');
    $collection->reject(static fn (string $value): bool => $value === 'a');
    $query->reject(static fn (string $value): bool => $value === 'a');
}
