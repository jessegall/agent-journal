<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes\Concerns;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\Contracts\ScopeSource;
use App\Support\Resolver\Contracts\SourcedScope;
use App\Support\Resolver\Exceptions\EntryValueRefused;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\Scopes\EntryValue;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Restricts a query with the value the scope's source gives in the running entry, a value read along an entry path or
 * the one record a resolver source reads, through the scope's model predicate; a source that gives none keeps no record.
 *
 * @phpstan-require-implements SourcedScope
 */
trait RestrictsBySourceValue
{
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

        if ($value->isDefined() && get_debug_type($value->get()) !== $type && ! self::isInstanceOf($value->get(), $type)) {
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
        if ($source instanceof ModelResolver) {
            return Some::create($source->recordIn($context));
        }

        $value = self::entryValueOf($source, $context);

        if ($value instanceof Option) {
            return $value;
        }

        return Some::create($value);
    }

    private static function entryValueOf(ScopeSource $source, ResolverContext $context): mixed
    {
        if (! $source instanceof EntryValue) {
            throw EntryValueRefused::unusableValue('an entry value or a resolver', $source::class);
        }

        return $context->value($source);
    }

    private static function isInstanceOf(mixed $value, string $type): bool
    {
        return Reflector::exists($type) && Reflector::of($type)->isInstance($value);
    }
}
