<?php

declare(strict_types=1);

namespace App\Deprecated\Support;

use Closure;
use Illuminate\Foundation\Application;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Changes what the container hands out for one piece of work only: an instance or a binding given for the work, or a
 * fresh set of scoped instances, and what it handed out before comes back when the work ends, also when it throws.
 *
 * @deprecated
 */
final readonly class ContainerScope
{
    public function __construct(private Application $container) {}

    /**
     * Runs the work with the instance as the container's answer for the type; the instance before it comes back after,
     * or with none the type's own binding answers again.
     *
     * @template TResult
     *
     * @param  class-string  $type
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function with(string $type, object $instance, Closure $work): mixed
    {
        /**
         * @var Option<object> $before
         */
        $before = $this->before($type);
        $this->container->instance($type, $instance);

        try {
            return $work();
        } finally {
            if ($before->isDefined()) {
                $this->container->instance($type, $before->get());
            } else {
                $this->container->forgetInstance($type);
            }
        }
    }

    /**
     * Runs the work with the type bound to the maker; the binding before it comes back after.
     *
     * @template TResult
     *
     * @param  class-string  $type
     * @param  Closure(): object  $builder
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function binding(string $type, Closure $builder, Closure $work): mixed
    {
        $before = $this->container->getBindings()[$type] ?? null;
        $this->container->bind($type, $builder);

        try {
            return $work();
        } finally {
            if ($before !== null) {
                $this->container->bind($type, $before['concrete'], $before['shared']);
            }
        }
    }

    /**
     * Runs the work with fresh scoped instances, forgotten again after it, so nothing scoped outlives the work.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function fresh(Closure $work): mixed
    {
        $this->container->forgetScopedInstances();

        try {
            return $work();
        } finally {
            $this->container->forgetScopedInstances();
        }
    }

    /**
     * Whether the container keeps an instance of the type now, made or given, so asking for it makes nothing new.
     */
    private function holdsInstance(string $type): bool
    {
        return $this->container->resolved($type) && $this->container->isShared($type);
    }

    /**
     * @param  class-string  $type
     * @return None|Some<mixed>
     */
    private function before(string $type): None|Some
    {
        if (! $this->holdsInstance($type)) {
            return None::create();
        }

        return new Some($this->container->make($type));
    }
}
