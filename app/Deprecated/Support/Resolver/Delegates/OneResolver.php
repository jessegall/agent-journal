<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Resolver\Delegates;

use Illuminate\Database\Eloquent\Model;
use App\Deprecated\Support\Resolver\Delegates\ModelResolverDelegate;

/**
 * Resolves one record: the record of the id, or the first the scope keeps; none is refused.
 *
 * @extends ModelResolverDelegate<Model>
 *
 * @deprecated
 */
final class OneResolver extends ModelResolverDelegate
{
    protected function resolveValue(): Model
    {
        return $this->query()->option()->getOrThrow($this->missing());
    }
}
