<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Resolver;

use App\Deprecated\Support\Resolver\Contracts\Resolver;
use App\Deprecated\Support\Resolver\AbstractResolver;

/**
 * A resolver whose value comes from another resolver it names, such as a CallbackResolver that has the container
 * inject what the read needs: any resolver, of records or not, can delegate.
 *
 * @template T
 *
 * @extends AbstractResolver<T>
 *
 * @deprecated
 */
abstract class DelegatingResolver extends AbstractResolver
{
    /**
     * @return T
     */
    final protected function resolveValue(): mixed
    {
        return $this->delegate()->resolve();
    }

    /**
     * @return Resolver<T>
     */
    abstract protected function delegate(): Resolver;
}
