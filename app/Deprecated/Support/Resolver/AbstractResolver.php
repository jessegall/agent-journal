<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Resolver;

use App\Deprecated\Support\Resolver\Contracts\Resolver;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use App\Deprecated\Support\Resolver\ResolverFactory;

/**
 * The base every resolver extends: it works its value out once, on the first call, and answers that value after.
 *
 * @template-covariant T
 *
 * @implements Resolver<T>
 *
 * @deprecated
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
        if (! $this->hasValue()) {
            $this->value = $this->resolveValue();
            $this->hasValue = true;
        }

        return $this->value;
    }

    /**
     * A copy of this resolver that has not read yet, for a narrowed copy that must read its own records.
     */
    final protected function unread(): static
    {
        return clone ($this, ['hasValue' => false]);
    }

    /**
     * What the resolver gave when it was read; none while it was never read.
     *
     * @return Option<T>
     */
    final public function resolvedValue(): Option
    {
        if (! $this->hasValue()) {
            return None::create();
        }

        return Some::create($this->value);
    }

    /**
     * @return T
     */
    final public function __invoke(): mixed
    {
        return $this->resolve();
    }

    /**
     * A resolver of this class, built by the container: the maker's inputs are passed by name, the rest is injected.
     */
    final protected static function construct(mixed ...$inputs): static
    {
        /**
         * @var array<string, mixed> $inputs named arguments arrive keyed by name
         */
        return ResolverFactory::make(static::class, $inputs);
    }

    /**
     * @return T
     */
    abstract protected function resolveValue(): mixed;

    private function hasValue(): bool
    {
        return (bool) ($this->hasValue);
    }
}
