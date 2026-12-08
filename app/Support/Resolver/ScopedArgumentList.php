<?php

declare(strict_types=1);

namespace App\Support\Resolver;

use App\Support\Reflection\Reflector;
use App\Support\Resolver\Contracts\Scope;
use Closure;

/**
 * What a #[Scoped] was given, read apart: the models named first, the scopes, the generated scopes, the reset flag and
 * what a value reads instead of its own name.
 */
final readonly class ScopedArgumentList
{
    private const string RESET = 'reset';

    /**
     * @param  array<int|string, mixed>  $given
     */
    public function __construct(private array $given) {}

    /**
     * Whether a parameter drops its class's scopes: reset: true.
     */
    public function resets(): bool
    {
        $isGiven = array_key_exists(self::RESET, $this->given);

        return $isGiven && $this->given[self::RESET] === true;
    }

    /**
     * The names given beside reset, which a #[Scoped] does not take: a value's target is given by position.
     *
     * @return list<string>
     */
    public function namedValues(): array
    {
        $named = array_filter($this->given, is_string(...), ARRAY_FILTER_USE_KEY);
        unset($named[self::RESET]);

        return array_keys($named);
    }

    /**
     * The models, interfaces or parents named first, whose resolvers the declared scopes cover; none on a parameter.
     *
     * @return list<class-string>
     */
    public function models(): array
    {
        $positional = $this->positional();
        $hasNoArguments = $positional === [];

        if ($hasNoArguments) {
            return [];
        }

        $first = array_values((array) $positional[0]);
        $isModelList = $first !== [] && array_all($first, self::isScopedClass(...));

        if ($isModelList) {
            return $first;
        }

        return [];
    }

    /**
     * The scope objects and scope classes given.
     *
     * @return list<Scope | class-string<Scope>>
     */
    public function scopes(): array
    {
        $scopes = array_filter($this->entries(), self::isScope(...));

        return array_values($scopes);
    }

    /**
     * The generated scopes given, such as InboxResolver::ATTACHED_TO, each with the targets that follow it.
     *
     * @return list<GeneratedScope>
     */
    public function generatedScopes(): array
    {
        $generated = [];

        foreach ($this->entries() as $entry) {
            $isTarget = ! self::isClosure($entry) && ! self::isScope($entry) && $generated !== [];

            if (self::isClosure($entry)) {
                $generated[] = new GeneratedScope($entry);
            }

            if ($isTarget) {
                $last = array_pop($generated);
                $generated[] = new GeneratedScope($last->build, [...$last->targets, $entry]);
            }
        }

        return $generated;
    }

    /**
     * @return list<mixed>
     */
    private function positional(): array
    {
        return array_values(array_filter($this->given, is_int(...), ARRAY_FILTER_USE_KEY));
    }

    /**
     * Every scope entry after the models, a list counting as its entries.
     *
     * @return list<mixed>
     */
    private function entries(): array
    {
        return array_merge(...array_map(self::entriesOf(...), $this->scopeArguments()));
    }

    /**
     * The positional arguments after the models named first.
     *
     * @return list<mixed>
     */
    private function scopeArguments(): array
    {
        $hasNoModels = $this->models() === [];

        if ($hasNoModels) {
            return $this->positional();
        }

        return array_slice($this->positional(), 1);
    }

    /**
     * @return list<mixed>
     */
    private static function entriesOf(mixed $argument): array
    {
        $isList = is_array($argument);

        if ($isList) {
            return array_values($argument);
        }

        return [$argument];
    }

    /**
     * Whether the value names what is scoped: a class or interface that is no scope.
     */
    private static function isScopedClass(mixed $value): bool
    {
        return is_string($value) && ! Reflector::matchesType($value, Scope::class);
    }

    private static function isScope(mixed $value): bool
    {
        return $value instanceof Scope || (is_string($value) && Reflector::matchesType($value, Scope::class));
    }

    private static function isClosure(mixed $value): bool
    {
        return $value instanceof Closure;
    }
}
