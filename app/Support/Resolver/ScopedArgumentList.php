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
        return ($this->given[self::RESET] ?? false) === true;
    }

    /**
     * By name what a value of a generated scope reads instead: a path, a bind or a value as it is.
     *
     * @return array<string, mixed>
     */
    public function paths(): array
    {
        $named = array_filter($this->given, is_string(...), ARRAY_FILTER_USE_KEY);
        unset($named[self::RESET]);

        return $named;
    }

    /**
     * The models, interfaces or parents named first, whose resolvers the declared scopes cover; none on a parameter.
     *
     * @return list<class-string>
     */
    public function models(): array
    {
        $first = array_values((array) ($this->positional()[0] ?? []));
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
     * The generated scopes given, such as InboxResolver::ATTACHED_TO.
     *
     * @return list<Closure>
     */
    public function generatedScopes(): array
    {
        $generated = array_filter($this->entries(), self::isClosure(...));

        return array_values($generated);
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
