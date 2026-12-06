<?php

declare(strict_types=1);

namespace App\Support\Resolver;

/**
 * The base every resolver extends: it works its value out once, on the first call, and answers that value after.
 *
 * @template-covariant T
 *
 * @implements Resolver<T>
 */
abstract class AbstractResolver implements Resolver
{
    private bool $hasValue = false;

    /**
     * @var T
     */
    private mixed $value;

    /**
     * @return T
     */
    public function resolve(): mixed
    {
        if (! $this->hasValue) {
            $this->value = $this->resolveValue();
            $this->hasValue = true;
        }

        return $this->value;
    }

    /**
     * @return T
     */
    final public function __invoke(): mixed
    {
        return $this->resolve();
    }

    /**
     * @return T
     */
    abstract protected function resolveValue(): mixed;
}
