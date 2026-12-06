<?php

declare(strict_types=1);

namespace App\Http\Pages;

/**
 * A class that resolves exactly one value: resolve() takes no arguments and gets all it needs through the constructor,
 * so it can be injected anywhere, or named on a page object's property with the Resolver attribute.
 *
 * @template-covariant T
 */
abstract class Resolver
{
    private bool $hasValue = false;

    /** @var T */
    private mixed $value;

    /**
     * @return T
     */
    final public function resolve(): mixed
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
    public function __invoke(): mixed
    {
        return $this->resolve();
    }

    /**
     * @return T
     */
    abstract protected function resolveValue(): mixed;
}
