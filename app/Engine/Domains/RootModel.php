<?php

declare(strict_types=1);

namespace App\Engine\Domains;

/**
 * The root of a domain: a model with a life of its own, addressed by its own id. Only a root is a command's target.
 */
abstract class RootModel extends DomainModel
{
    /**
     * The root with this id, locked for the running command; refused when there is none.
     */
    public static function lockedFind(string $id): static
    {
        return new static()->newQuery()->whereKey($id)->lockForUpdate()->firstOrFail();
    }
}
