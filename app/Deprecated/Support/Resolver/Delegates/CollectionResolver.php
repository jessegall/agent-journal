<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Resolver\Delegates;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use App\Deprecated\Support\Resolver\Delegates\ModelResolverDelegate;

/**
 * Resolves every record: each of the ids, a missing one refused, or all the scope keeps in its order.
 *
 * @extends ModelResolverDelegate<Collection<int, Model>>
 *
 * @deprecated
 */
final class CollectionResolver extends ModelResolverDelegate
{
    /**
     * @return Collection<int, Model>
     */
    protected function resolveValue(): Collection
    {
        if ($this->isById()) {
            return $this->requiredRecords();
        }

        return $this->query()->get()->toBase();
    }
}
