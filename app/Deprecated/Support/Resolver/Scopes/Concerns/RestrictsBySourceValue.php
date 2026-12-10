<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Resolver\Scopes\Concerns;

use App\Deprecated\Models\Support\JournalBuilder;
use App\Engine\Reflection\Reflector;
use App\Deprecated\Support\Resolver\Contracts\ScopeSource;
use App\Deprecated\Support\Resolver\Contracts\SourcedScope;
use App\Deprecated\Support\Resolver\EntryPath;
use App\Deprecated\Support\Resolver\Exceptions\EntryValueRefused;
use App\Deprecated\Support\Resolver\ModelResolver;
use App\Deprecated\Support\Resolver\ResolverContext;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Restricts a query with the value the scope's source gives in the running entry, a value read along an entry path or
 * the one record a resolver source reads, through the scope's model predicate; a source that gives none keeps no record.
 *
 * @phpstan-require-implements SourcedScope
 *
 * @deprecated
 */
trait RestrictsBySourceValue
{
    public readonly ScopeSource $source;

    /**
     * @param  string | ScopeSource  $source  the path of a value of what the method is handed, or a source; with
     *                                        nothing given, the value the scope reads by convention
     */
    public function __construct(string|ScopeSource $source = '')
    {
        $this->source = match (true) {
            $source instanceof EntryPath => $source->orNamed(static::conventionalPath()),
            $source instanceof ScopeSource => $source,
            default => new EntryPath($source)->orNamed(static::conventionalPath()),
        };
    }

    /**
     * The path the scope reads when it is given none, such as sessionId; empty for a scope that has no such name.
     */
    protected static function conventionalPath(): string
    {
        return '';
    }

    /**
     * Applies the scope's model predicate with the source's value, or keeps no record when the source gives none.
     *
     * @param  JournalBuilder<*>  $query
     * @param  string  $type  the one type the scope takes: a class, string or int
     *
     * @throws EntryValueRefused when the source gives a value of another type
     */
    protected function restrictBySource(JournalBuilder $query, ResolverContext $context, string $type): void
    {
        $value = $this->sourceValue($context, $type);

        if ($value->isEmpty()) {
            $query->whereKey([]);

            return;
        }

        $query->{$this->predicate()}($value->get());
    }

    /**
     * The value the source gives in the running entry, checked to be of the one type the scope takes; none when the
     * source gives none.
     *
     * @return Option<mixed>
     *
     * @throws EntryValueRefused when the source gives a value of another type
     */
    protected function sourceValue(ResolverContext $context, string $type): Option
    {
        $value = self::valueOf($this->source, $context);

        if ($this->hasDifferentValueType($value, $type)) {
            throw EntryValueRefused::unusableValue($type, get_debug_type($value->get()));
        }

        return $value;
    }

    /**
     * The value the source gives; a value that is itself an Option is that Option.
     *
     * @return Option<mixed>
     */
    private static function valueOf(ScopeSource $source, ResolverContext $context): Option
    {
        if (self::isModelResolver($source)) {
            return Some::create($source->recordIn($context));
        }

        $value = self::entryValueOf($source, $context);

        if (self::isOption($value)) {
            return $value;
        }

        return Some::create($value);
    }

    private static function entryValueOf(ScopeSource $source, ResolverContext $context): mixed
    {
        if (! self::isBind($source)) {
            throw EntryValueRefused::unusableValue('an entry value or a resolver', $source::class);
        }

        return $context->value($source);
    }

    private static function isInstanceOf(mixed $value, string $type): bool
    {
        return Reflector::exists($type) && Reflector::of($type)->isInstance($value);
    }

    /** @phpstan-assert-if-true ModelResolver<*, *> $source */
    private static function isModelResolver(ScopeSource $source): bool
    {
        return $source instanceof ModelResolver;
    }

    /** @phpstan-assert-if-true Option<mixed> $value */
    private static function isOption(mixed $value): bool
    {
        return $value instanceof Option;
    }

    /** @phpstan-assert-if-true EntryPath $source */
    private static function isBind(ScopeSource $source): bool
    {
        return $source instanceof EntryPath;
    }

    /** @param  \PhpOption\Option<*>  $value */
    private function hasDifferentValueType(Option $value, string $type): bool
    {
        return $value->isDefined() && get_debug_type($value->get()) !== $type && ! self::isInstanceOf($value->get(), $type);
    }
}
