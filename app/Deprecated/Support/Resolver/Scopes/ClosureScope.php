<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Resolver\Scopes;

use App\Deprecated\Models\Support\JournalBuilder;
use App\Engine\Reflection\Reflector;
use App\Deprecated\Support\Resolver\Contracts\Scope;
use App\Deprecated\Support\Resolver\EntryPath;
use App\Deprecated\Support\Resolver\ResolverContext;
use Closure;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * A scope written as a closure over the query: each bind is read from what the method is handed and passed on in
 * order. A bound option that holds nothing leaves the query as it is.
 *
 * @deprecated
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
     * @param  Closure  $narrowing  the model's own narrowing, called with the query and the values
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
        $values = $this->valuesIn($context);

        if ($values->isEmpty()) {
            return;
        }

        ($this->narrowing)($query, ...$values->get());
    }

    /**
     * The values the narrowing takes, read in the context; none when an empty option means the scope is skipped.
     *
     * @return Option<list<mixed>>
     */
    private function valuesIn(ResolverContext $context): Option
    {
        $values = [];

        foreach ($this->values as $position => $given) {
            $value = self::valueOf($given, $context);
            $takesOption = Reflector::acceptsOptionAt($this->narrowing, $position + 1);
            $skipsScope = $value instanceof Option && $value->isEmpty() && ! $takesOption;

            if ($skipsScope) {
                return None::create();
            }

            $values[] = self::passedValue($value, $takesOption);
        }

        return new Some($values);
    }

    /**
     * The value as the narrowing takes it: a bind read from what the method is handed, else the value as given.
     */
    private static function valueOf(mixed $given, ResolverContext $context): mixed
    {
        if ($given instanceof EntryPath) {
            return $context->value($given);
        }

        return $given;
    }

    /**
     * The value as the narrowing's parameter takes it: an option unwrapped, unless the parameter takes the option.
     */
    private static function passedValue(mixed $value, bool $takesOption): mixed
    {
        $isUnwrapped = $value instanceof Option && ! $takesOption;

        if ($isUnwrapped) {
            return $value->get();
        }

        return $value;
    }
}
