<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Resolver;

use Closure;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Container\Container;
use App\Deprecated\Support\Resolver\AbstractResolver;

/**
 * A resolver of what its callback answers; the callback is given the services it asks for only when it is resolved.
 *
 * @template T
 *
 * @extends AbstractResolver<T>
 *
 * @deprecated
 */
#[Scoped]
final class CallbackResolver extends AbstractResolver
{
    /**
     * @param  Closure  $callback  a closure that answers T, asking for any services it needs by type
     */
    public function __construct(private readonly Closure $callback) {}

    /**
     * @return T
     */
    protected function resolveValue(): mixed
    {
        return Container::getInstance()->call($this->callback);
    }
}
