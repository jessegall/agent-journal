<?php

declare(strict_types=1);

namespace App\Resolvers\Sessions;

use App\Sessions\Models\TurnDispatch;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The TurnDispatch records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, TurnDispatch>
 *
 * @method TurnDispatchResolver one(string $id)
 * @method TurnDispatchResolver option(string $id)
 * @method TurnDispatchResolver collection(string ...$ids)
 * @method TurnDispatchResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection claimed(int $limit)
 * @method ScopedRecordSelection nextDue()
 * @method ScopedRecordSelection withIdHeldBy(string $id, string $claim)
 */
class TurnDispatchResolver extends ModelResolver
{
    /**
     * @return class-string<TurnDispatch>
     */
    public static function modelClass(): string
    {
        return TurnDispatch::class;
    }

    /**
     * The dispatches a claim still holds, locked, at most the most a dispatcher holds at once.
     *
     * @return ScopedRecordSelection<TurnDispatch>
     */
    protected static function scopeClaimed(int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->claimed()->limit($limit));
    }

    /**
     * The dispatches due, longest due first.
     *
     * @return ScopedRecordSelection<TurnDispatch>
     */
    protected static function scopeNextDue(): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->due()->oldestDueFirst());
    }

    /**
     * The dispatch while this claim still holds it, locked; none once another claim took it or it was settled.
     *
     * @return ScopedRecordSelection<TurnDispatch>
     */
    protected static function scopeWithIdHeldBy(string $id, string $claim): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($id)->heldBy($claim));
    }
}
