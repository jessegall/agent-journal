<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Contracts\Scope;
use App\Support\Resolver\ResolverContext;

/**
 * Keeps the records the model's own named predicate keeps, such as active. A predicate that takes values is given
 * them after its name: a plain value as it is, or a Bind for a value of what the method is handed.
 */
final readonly class PredicateScope implements Scope
{
    /**
     * @var list<mixed>
     */
    private array $arguments;

    public function __construct(private string $predicate, mixed ...$arguments)
    {
        $this->arguments = array_values($arguments);
    }

    public function predicate(): string
    {
        return $this->predicate;
    }

    public function restrict(JournalBuilder $query, ResolverContext $context): void
    {
        $values = [];

        foreach ($this->arguments as $argument) {
            $values[] = self::valueOf($argument, $context);
        }

        $query->{$this->predicate}(...$values);
    }

    /**
     * The argument as the condition takes it: a bound value read from what the method is handed, else the argument.
     */
    private static function valueOf(mixed $argument, ResolverContext $context): mixed
    {
        if (self::isBind($argument)) {
            return $context->value($argument);
        }

        return $argument;
    }

    /** @phpstan-assert-if-true Bind $argument */
    private static function isBind(mixed $argument): bool
    {
        return $argument instanceof Bind;
    }
}
