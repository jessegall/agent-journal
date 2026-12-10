<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Resolver\Delegates;

use App\Deprecated\Models\Support\JournalBuilder;
use Closure;
use Illuminate\Database\Eloquent\Model;
use App\Deprecated\Support\Resolver\Delegates\ModelResolverDelegate;

/**
 * Resolves what a hand-written read takes from the target's query, such as a count or a list of ids. It selects no
 * records of its own, so whether any exist cannot be asked of it.
 *
 * @extends ModelResolverDelegate<mixed>
 *
 * @deprecated
 */
final class QueryCallbackResolver extends ModelResolverDelegate
{
    /**
     * @var Closure(never): mixed
     */
    private Closure $read;

    /**
     * The delegate that reads with the closure, given the target's query.
     *
     * @param  Closure(never): mixed  $read
     */
    public static function from(Closure $read): self
    {
        return clone (self::inScope(self::everyRecord(...)), ['read' => $read]);
    }

    public function selectionOf(JournalBuilder $query): JournalBuilder
    {
        return $query;
    }

    public function selectsRecords(): bool
    {
        return false;
    }

    protected function resolveValue(): mixed
    {
        // @phpstan-ignore argument.type (the read is written for the model of the target this delegate reads)
        return ($this->read)($this->query());
    }

    /**
     * @param  JournalBuilder<Model>  $query
     */
    private static function everyRecord(JournalBuilder $query): void {}
}
