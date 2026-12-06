<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Agents\Exceptions\StackMissing;
use App\Agents\Models\AgentStackRecord;
use App\Resolvers\Agents\Generated\AgentStackRecordResolverMakers;
use App\Resolvers\Contracts\SubjectResolver;
use App\States\Data\StackTarget;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * The AgentStackRecord records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in AgentStackRecordResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<AgentStackRecord>
 *
 * @method static AgentStackRecordResolver<AgentStackRecord> & RecordResolver<AgentStackRecord> oneById(string $id)
 * @method static AgentStackRecordResolver<Option<AgentStackRecord>> & OptionResolver<AgentStackRecord> optionalById(string $id)
 * @method static AgentStackRecordResolver<Collection<int, AgentStackRecord>> & CollectionResolver<AgentStackRecord> manyById(string ...$ids)
 * @method static AgentStackRecordResolver<LengthAwarePaginator<int, AgentStackRecord>> & PaginatorResolver<AgentStackRecord> pageById(RecordPage $page, string ...$ids)
 * @method static AgentStackRecordResolver<list<StackTarget>> targetsHolding(list<string> $typeKeys)
 * @method static AgentStackRecordResolver<list<StackTarget>> targetsWithBottomOtherThan(string $typeKey)
 * @method static AgentStackRecordResolver<AgentStackRecord> openFor(StackTarget $target)
 * @method static AgentStackRecordResolver<AgentStackRecord> openAuthorizedFor(StackTarget $target)
 * @method static AgentStackRecordResolver<Option<AgentStackRecord>> activeFor(StackTarget $target)
 * @method static AgentStackRecordResolver<Option<AgentStackRecord>> activeAuthorizedFor(StackTarget $target)
 * @method static AgentStackRecordResolver<AgentStackRecord> forTargetOfAnyAgent(StackTarget $target)
 * @method static AgentStackRecordResolver<AgentStackRecord> authorizedRecordFor(StackTarget $target)
 * @method static ScopedRecordSelection<AgentStackRecord, AgentStackRecordResolver<AgentStackRecord> & RecordResolver<AgentStackRecord>, AgentStackRecordResolver<Option<AgentStackRecord>> & OptionResolver<AgentStackRecord>, AgentStackRecordResolver<Collection<int, AgentStackRecord>> & CollectionResolver<AgentStackRecord>, AgentStackRecordResolver<LengthAwarePaginator<int, AgentStackRecord>> & PaginatorResolver<AgentStackRecord>> authorizedFor(StackTarget $target)
 * @method static ScopedRecordSelection<AgentStackRecord, AgentStackRecordResolver<AgentStackRecord> & RecordResolver<AgentStackRecord>, AgentStackRecordResolver<Option<AgentStackRecord>> & OptionResolver<AgentStackRecord>, AgentStackRecordResolver<Collection<int, AgentStackRecord>> & CollectionResolver<AgentStackRecord>, AgentStackRecordResolver<LengthAwarePaginator<int, AgentStackRecord>> & PaginatorResolver<AgentStackRecord>> tickingOpenFrom(string $stackId, int $limit)
 */
class AgentStackRecordResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use AgentStackRecordResolverMakers<T>
     */
    use AgentStackRecordResolverMakers;

    /**
     * The targets of every active stack whose session runs and that holds a frame of one of the state types, of any
     * agent: the stacks a fact reaches because one of their states listens for it.
     *
     * @param  list<string>  $typeKeys
     * @return AgentStackRecordResolver<list<StackTarget>>
     */
    protected static function scopeTargetsHolding(array $typeKeys): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readTargetsHolding($query, $typeKeys));
    }

    /**
     * @param  JournalBuilder<AgentStackRecord>  $query
     * @param  list<string>  $typeKeys
     * @return list<StackTarget>
     */
    private static function readTargetsHolding(JournalBuilder $query, array $typeKeys): array
    {
        $targets = [];

        $query->runningOpen()->chunkById(100, function ($records) use ($typeKeys, &$targets): void {
            foreach ($records as $record) {
                if ($record->frames->holdAnyOf($typeKeys)) {
                    $targets[] = $record->target;
                }
            }
        });

        return $targets;
    }

    /**
     * The targets of every active stack whose session runs and whose bottom is not of the state type, of any agent:
     * the stacks a change of the bottom state leaves to rebuild.
     *
     * @return AgentStackRecordResolver<list<StackTarget>>
     */
    protected static function scopeTargetsWithBottomOtherThan(string $typeKey): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readTargetsWithBottomOtherThan($query, $typeKey));
    }

    /**
     * @param  JournalBuilder<AgentStackRecord>  $query
     * @return list<StackTarget>
     */
    private static function readTargetsWithBottomOtherThan(JournalBuilder $query, string $typeKey): array
    {
        $targets = [];

        $query->runningOpen()->chunkById(100, function ($records) use ($typeKey, &$targets): void {
            foreach ($records as $record) {
                if (! $record->frames->hasBottomOf($typeKey)) {
                    $targets[] = $record->target;
                }
            }
        });

        return $targets;
    }

    /**
     * The active stack of the target, locked for this transaction.
     *
     * @return AgentStackRecordResolver<AgentStackRecord>
     */
    protected static function scopeOpenFor(StackTarget $target): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readOpenFor($query, $target));
    }

    /**
     * @param  JournalBuilder<AgentStackRecord>  $query
     */
    private static function readOpenFor(JournalBuilder $query, StackTarget $target): AgentStackRecord
    {
        $record = $query
            ->forTarget($target)
            ->firstOr(StackMissing::throwing()->forTarget($target->description()));

        $record->assertOpen($target);

        return $record;
    }

    /**
     * The active stack of a target the caller was authorized for (its start, or a user acting on it), read through
     * the explicit authorized query and locked.
     *
     * @return AgentStackRecordResolver<AgentStackRecord>
     */
    protected static function scopeOpenAuthorizedFor(StackTarget $target): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readOpenAuthorizedFor($query, $target));
    }

    /**
     * @param  JournalBuilder<AgentStackRecord>  $query
     */
    private static function readOpenAuthorizedFor(JournalBuilder $query, StackTarget $target): AgentStackRecord
    {
        $record = $query
            ->authorizedFor($target)
            ->firstOr(StackMissing::throwing()->forTarget($target->description()));

        $record->assertOpen($target);

        return $record;
    }

    /**
     * The active stack of the target as the caller may read it, unlocked; none when it is missing or closed.
     *
     * @return AgentStackRecordResolver<Option<AgentStackRecord>>
     */
    protected static function scopeActiveFor(StackTarget $target): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readActiveFor($query, $target));
    }

    /**
     * @param  JournalBuilder<AgentStackRecord>  $query
     * @return Option<AgentStackRecord>
     */
    private static function readActiveFor(JournalBuilder $query, StackTarget $target): Option
    {
        $record = $query->forTarget($target)->first();

        if ($record !== null && $record->isActive()) {
            return new Some($record);
        }

        return None::create();
    }

    /**
     * The active stack of a target the caller was authorized for, locked; none when it is missing or closed.
     *
     * @return AgentStackRecordResolver<Option<AgentStackRecord>>
     */
    protected static function scopeActiveAuthorizedFor(StackTarget $target): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readActiveAuthorizedFor($query, $target));
    }

    /**
     * @param  JournalBuilder<AgentStackRecord>  $query
     * @return Option<AgentStackRecord>
     */
    private static function readActiveAuthorizedFor(JournalBuilder $query, StackTarget $target): Option
    {
        $record = $query->authorizedFor($target)->first();

        if ($record !== null && $record->isActive()) {
            return new Some($record);
        }

        return None::create();
    }

    /**
     * The target's stack, whichever agent holds it, locked for an investigation hold.
     *
     * @return AgentStackRecordResolver<AgentStackRecord>
     */
    protected static function scopeForTargetOfAnyAgent(StackTarget $target): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readForTargetOfAnyAgent($query, $target));
    }

    /**
     * The stack of a target the caller was authorized for, locked, open or closed; a missing one is refused.
     *
     * @return AgentStackRecordResolver<AgentStackRecord>
     */
    protected static function scopeAuthorizedRecordFor(StackTarget $target): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readAuthorizedRecordFor($query, $target));
    }

    /**
     * @param  JournalBuilder<AgentStackRecord>  $query
     *
     * @throws StackMissing
     */
    private static function readForTargetOfAnyAgent(JournalBuilder $query, StackTarget $target): AgentStackRecord
    {
        $missing = StackMissing::throwing()->forTarget($target->description());

        return $query->acrossEveryAgent()->forTarget($target)->firstOr($missing);
    }

    /**
     * @param  JournalBuilder<AgentStackRecord>  $query
     *
     * @throws StackMissing
     */
    private static function readAuthorizedRecordFor(JournalBuilder $query, StackTarget $target): AgentStackRecord
    {
        $missing = StackMissing::throwing()->forTarget($target->description());

        return $query->authorizedFor($target)->firstOr($missing);
    }

    /**
     * The stack the target is authorized for.
     *
     * @return ScopedRecordSelection<AgentStackRecord, AgentStackRecordResolver<AgentStackRecord> & RecordResolver<AgentStackRecord>, AgentStackRecordResolver<Option<AgentStackRecord>> & OptionResolver<AgentStackRecord>, AgentStackRecordResolver<Collection<int, AgentStackRecord>> & CollectionResolver<AgentStackRecord>, AgentStackRecordResolver<LengthAwarePaginator<int, AgentStackRecord>> & PaginatorResolver<AgentStackRecord>>
     */
    protected static function scopeAuthorizedFor(StackTarget $target): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->authorizedFor($target));
    }

    /**
     * The open stacks that tick, from this stack on, oldest first, at most this many.
     *
     * @return ScopedRecordSelection<AgentStackRecord, AgentStackRecordResolver<AgentStackRecord> & RecordResolver<AgentStackRecord>, AgentStackRecordResolver<Option<AgentStackRecord>> & OptionResolver<AgentStackRecord>, AgentStackRecordResolver<Collection<int, AgentStackRecord>> & CollectionResolver<AgentStackRecord>, AgentStackRecordResolver<LengthAwarePaginator<int, AgentStackRecord>> & PaginatorResolver<AgentStackRecord>>
     */
    protected static function scopeTickingOpenFrom(string $stackId, int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->tickingOpen()
            ->fromKey($stackId)
            ->oldestFirst()
            ->limit($limit));
    }
}
