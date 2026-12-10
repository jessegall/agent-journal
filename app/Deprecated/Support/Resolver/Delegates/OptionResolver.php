<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Resolver\Delegates;

use Illuminate\Database\Eloquent\Model;
use PhpOption\Option;
use App\Deprecated\Support\Resolver\Delegates\ModelResolverDelegate;

/**
 * Resolves the record of the id, or the first the scope keeps, or none when it is absent.
 *
 * @extends ModelResolverDelegate<Option<Model>>
 *
 * @deprecated
 */
final class OptionResolver extends ModelResolverDelegate
{
    /**
     * @return Option<Model>
     */
    protected function resolveValue(): Option
    {
        return $this->query()->option();
    }
}
