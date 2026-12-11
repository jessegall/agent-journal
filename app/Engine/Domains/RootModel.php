<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use PhpOption\Option;

/**
 * The root of a domain: a model addressed by its own id. Only a root is a command's target.
 *
 * @phpstan-consistent-constructor
 */
abstract class RootModel extends DomainModel
{
    // ----------[ Queries ]----------

    /**
     * The root with this id, locked for the running command; refused when there is none.
     */
    public static function findLockedOrFail(string $id): static
    {
        return new static()->newQuery()->whereKey($id)->lockForUpdate()->firstOrFail();
    }

    /**
     * The root with this id; none when there is none.
     *
     * @return Option<static>
     */
    public static function findById(string $id): Option
    {
        $root = static::query()->withId($id)->first();

        return Option::fromValue($root);
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the query to the record with the id.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function withId(Builder $query, string $id): void
    {
        $query->whereKey($id);
    }
}
