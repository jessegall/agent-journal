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
     * The values the narrowing takes, each a bind read from what the method is handed or a value as it is.
     *
     * @var list<mixed>
     */
    private array $values;

    /**
     * @param  Closure(JournalBuilder<*>, mixed...): mixed  $narrowing
     */
    public function __construct(private Closure $narrowing, mixed ...$values)
    {
        $this->values = array_values($values);
    }

    public function predicate(): string
    {
        return '';
    }

    public function restrict(JournalBuilder $query, ResolverContext $context): void
    {
        $values = [];

        foreach ($this->values as $given) {
            $value = self::valueOf($given, $context);

            $isEmptyOption = $value instanceof Option && $value->isEmpty();

            if ($isEmptyOption) {
                return;
            }

            $values[] = $value instanceof Option ? $value->get() : $value;
        }

        ($this->narrowing)($query, ...$values);
    }

    /**
     * The value as the narrowing takes it: a bind read from what the method is handed, else the value as given.
     */
    private static function valueOf(mixed $given, ResolverContext $context): mixed
    {
        $isBind = $given instanceof Bind;

        if ($isBind) {
            return $context->value($given);
        }

        return $given;
    }
}
