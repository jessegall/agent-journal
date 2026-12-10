<?php

declare(strict_types=1);

namespace App\Deprecated\Http;

use App\Deprecated\Http\Contracts\ScrollPageResolver;
use App\Deprecated\Support\Resolver\Contracts\Resolver;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverContextStack;
use App\Deprecated\Support\Resolver\ResolverFactory;
use Closure;
use Inertia\ProvidesScrollMetadata;
use App\Deprecated\Http\ReadOnce;

/**
 * A prop's resolver made the first time it is read, inside the context it reads in: a value Inertia never selects
 * makes neither the context nor the resolver.
 *
 * @deprecated
 */
final class DelayedResolver
{
    private readonly ReadOnce $context;

    private readonly ReadOnce $resolver;

    /**
     * @param  Closure(): ResolverContext  $makeContext
     * @param  Closure(ResolverContext): (Resolver<mixed>|ScrollPageResolver<mixed>)  $makeResolver
     */
    public function __construct(
        Closure $makeContext,
        Closure $makeResolver,
        private readonly ResolverContextStack $contexts,
    ) {
        $this->context = new ReadOnce($makeContext);
        $this->resolver = new ReadOnce(fn (): object => $makeResolver(($this->context)()));
    }

    /**
     * The resolver of this class, built by the resolver factory in the context the factory makes.
     *
     * @param  class-string<Resolver<mixed>|ScrollPageResolver<mixed>>  $class
     * @param  Closure(): ResolverContext  $makeContext
     */
    public static function of(string $class, Closure $makeContext, ResolverContextStack $contexts): self
    {
        return new self(
            $makeContext,
            fn (ResolverContext $context): object => ResolverFactory::build($class, $context),
            $contexts,
        );
    }

    /**
     * Runs an operation on the resolver inside its context.
     *
     * @template TResult
     *
     * @param  Closure(Resolver<mixed>&ScrollPageResolver<mixed>): TResult  $operation
     * @return TResult
     */
    public function run(Closure $operation): mixed
    {
        return $this->contexts->within(($this->context)(), fn (): mixed => $operation(($this->resolver)()));
    }

    public function resolve(): mixed
    {
        return $this->run(fn (Resolver|ScrollPageResolver $resolver): mixed => $resolver->resolve());
    }

    /**
     * The scroll metadata around a page, asked of a resolver that pages a scroll.
     */
    public function pagesAround(mixed $page): ProvidesScrollMetadata
    {
        return $this->run(fn (ScrollPageResolver $resolver): ProvidesScrollMetadata => $resolver->pagesAround($page));
    }
}
