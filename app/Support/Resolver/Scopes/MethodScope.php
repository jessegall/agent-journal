<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\Contracts\Scope;
use App\Support\Resolver\ResolverContext;
use Closure;

/**
 * A scope a class writes as a static method of its own, such as #[Scoped(self::ofListedAgents(...))]: the method is
 * handed what the handler is handed and gives the narrowing, which calls the model's scopes on the query.
 */
final readonly class MethodScope implements Scope
{
    /**
     * @param  Closure(object): (Closure(JournalBuilder<*>): mixed)  $method
     */
    public function __construct(private Closure $method) {}

    public function predicate(): string
    {
        return '';
    }

    public function restrict(JournalBuilder $query, ResolverContext $context): void
    {
        $narrowing = ($this->method)($context->handed());

        $narrowing($query);
    }
}
