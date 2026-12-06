<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes\Concerns;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\ScopeSource;
use App\Support\Resolver\Contracts\SourcedScope;
use App\Support\Resolver\Exceptions\EntryValueRefused;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\Scopes\EntryValue;
use Closure;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Restricts a query with the value the scope's source gives in the running entry: a value read along an entry path, or
 * the one record a resolver source reads. The scope takes one type; a source that gives none keeps no record.
 *
 * @phpstan-require-implements SourcedScope
 */
trait RestrictsBySourceValue
{
    /**
     * @param  JournalBuilder<*>  $query
     * @param  string  $type  the one type the scope takes: a class, string or int
     * @param  Closure(JournalBuilder<*>, mixed): void  $predicate  the subject's predicate for the value
     *
     * @throws EntryValueRefused when the source gives a value of another type
     */
    protected function restrictBySource(
        JournalBuilder $query,
        ResolverContext $context,
        string $type,
        Closure $predicate,
    ): void {
        $value = self::valueOf($this->source, $context);

        if ($value->isEmpty()) {
            $query->whereKey([]);

            return;
        }

        if (get_debug_type($value->get()) !== $type && ! $value->get() instanceof $type) {
            throw EntryValueRefused::unusableValue($type, get_debug_type($value->get()));
        }

        $predicate($query, $value->get());
    }

    /**
     * The value the source gives; a value that is itself an Option is that Option.
     *
     * @return Option<mixed>
     */
    private static function valueOf(ScopeSource $source, ResolverContext $context): Option
    {
        $value = $source instanceof ModelResolver ? $source->recordIn($context) : self::entryValueOf($source, $context);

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
}
