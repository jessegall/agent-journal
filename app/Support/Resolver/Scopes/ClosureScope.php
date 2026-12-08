<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Contracts\Scope;
use App\Support\Resolver\ResolverContext;
use Closure;
use PhpOption\Option;

/**
 * A scope written as a closure over the query: each bind is read from what the method is handed and passed on in
 * order. A bound option that holds nothing leaves the query as it is.
 */
final readonly class ClosureScope implements Scope
{
    /**
     * @var list<Bind>
     */
    private array $binds;

    /**
     * @param  Closure(JournalBuilder<*>, mixed...): mixed  $narrowing
     */
    public function __construct(private Closure $narrowing, Bind ...$binds)
    {
        $this->binds = array_values($binds);
    }

    public function predicate(): string
    {
        return '';
    }

    public function restrict(JournalBuilder $query, ResolverContext $context): void
    {
        $values = [];

        foreach ($this->binds as $bind) {
            $value = $context->value($bind);

            if ($value instanceof Option && $value->isEmpty()) {
                return;
            }

            $values[] = $value instanceof Option ? $value->get() : $value;
        }

        ($this->narrowing)($query, ...$values);
    }
}
