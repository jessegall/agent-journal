<?php

declare(strict_types=1);

namespace App\Engine\Domains;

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
        return static::query()->whereKey($id)->option();
    }
}
