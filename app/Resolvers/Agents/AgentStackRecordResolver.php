<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Actors\ActorReference;
use App\Agents\Enums\StackStatus;
use App\Agents\Exceptions\StackMissing;
use App\Agents\Models\AgentStackRecord;
use App\Resolvers\Agents\Generated\AgentStackRecordResolverMakers;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\States\Data\StackTarget;
use App\Support\Eloquent\AgentSessionScope;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\ScopedRecords;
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
 * @implements ResolvesRecordsContract<AgentStackRecord>
 *
 * @method static ScopedRecords<AgentStackRecord, AgentStackRecordResolver<AgentStackRecord> & RecordResolver<AgentStackRecord>, AgentStackRecordResolver<Option<AgentStackRecord>> & OptionResolver<AgentStackRecord>, AgentStackRecordResolver<Collection<int, AgentStackRecord>> & CollectionResolver<AgentStackRecord>, AgentStackRecordResolver<LengthAwarePaginator<int, AgentStackRecord>> & PaginatorResolver<AgentStackRecord>> authorizedFor(StackTarget $target)
 * @method static ScopedRecords<AgentStackRecord, AgentStackRecordResolver<AgentStackRecord> & RecordResolver<AgentStackRecord>, AgentStackRecordResolver<Option<AgentStackRecord>> & OptionResolver<AgentStackRecord>, AgentStackRecordResolver<Collection<int, AgentStackRecord>> & CollectionResolver<AgentStackRecord>, AgentStackRecordResolver<LengthAwarePaginator<int, AgentStackRecord>> & PaginatorResolver<AgentStackRecord>> tickingOpenFrom(string $stackId, int $limit)
 */
class AgentStackRecordResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use AgentStackRecordResolverMakers<T>
     */
    use AgentStackRecordResolverMakers;

    /**
     * The active stacks of these sessions that hold a frame of the state type, live or finished: the stacks worth
     * restoring to see whether that frame is still live.
     *
     * @param  list<string>  $ids
     * @return AgentStackRecordResolver<list<AgentStackRecord>>
     */
    public static function activeOfSessionsHolding(array $ids, string $typeKey): self
    {
        return new self(static fn (JournalBuilder $query) => self::readActiveOfSessionsHolding($query, $ids, $typeKey));
    }

    /**
     * @param  JournalBuilder<AgentStackRecord>  $query
     * @param  list<string>  $ids
     * @return list<AgentStackRecord>
     */
    private static function readActiveOfSessionsHolding(JournalBuilder $query, array $ids, string $typeKey): array
    {
        $stacks = $query->withoutGlobalScope(AgentSessionScope::class)
            ->ofSessions($ids)
            ->inStatus(StackStatus::Active)
            ->limit(max(count($ids), 1))
            ->get()
            ->filter(fn (AgentStackRecord $record) => $record->frames->holdAnyOf([$typeKey]));

        return array_values($stacks->all());
    }

    /**
     * The targets of every active stack whose session runs and that holds a frame of one of the state types, of any
     * agent: the stacks a fact reaches because one of their states listens for it.
     *
     * @param  list<string>  $typeKeys
     * @return AgentStackRecordResolver<list<StackTarget>>
     */
    public static function targetsHolding(array $typeKeys): self
    {
        return new self(static fn (JournalBuilder $query) => self::readTargetsHolding($query, $typeKeys));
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
    public static function targetsWithBottomOtherThan(string $typeKey): self
    {
        return new self(static fn (JournalBuilder $query) => self::readTargetsWithBottomOtherThan($query, $typeKey));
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
    public static function lockedFor(StackTarget $target): self
    {
        return new self(static fn (JournalBuilder $query) => self::readLockedFor($query, $target));
    }

    /**
     * @param  JournalBuilder<AgentStackRecord>  $query
     */
    private static function readLockedFor(JournalBuilder $query, StackTarget $target): AgentStackRecord
    {
        $record = $query->locked()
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
    public static function lockedAuthorizedFor(StackTarget $target): self
    {
        return new self(static fn (JournalBuilder $query) => self::readLockedAuthorizedFor($query, $target));
    }

    /**
     * @param  JournalBuilder<AgentStackRecord>  $query
     */
    private static function readLockedAuthorizedFor(JournalBuilder $query, StackTarget $target): AgentStackRecord
    {
        $record = $query->locked()
            ->authorizedFor($target)
            ->firstOr(StackMissing::throwing()->forTarget($target->description()));

        $record->assertOpen($target);

        return $record;
    }

    /**
     * The actor's active stacks in these sessions, locked, in session order.
     *
     * @param  list<string>  $sessions
     * @return AgentStackRecordResolver<list<AgentStackRecord>>
     */
    public static function lockedActiveOf(ActorReference $actor, array $sessions): self
    {
        return new self(static fn (JournalBuilder $query) => self::readLockedActiveOf($query, $actor, $sessions));
    }

    /**
     * @param  JournalBuilder<AgentStackRecord>  $query
     * @param  list<string>  $sessions
     * @return list<AgentStackRecord>
     */
    private static function readLockedActiveOf(JournalBuilder $query, ActorReference $actor, array $sessions): array
    {
        if ($sessions === []) {
            return [];
        }

        $stacks = $query->locked()->historyOf($actor)->ofSessions($sessions)
            ->inStatus(StackStatus::Active)
            ->inSessionOrder()->get();

        return array_values($stacks->all());
    }

    /**
     * The active stack of the target as the caller may read it, unlocked; none when it is missing or closed.
     *
     * @return AgentStackRecordResolver<Option<AgentStackRecord>>
     */
    public static function activeFor(StackTarget $target): self
    {
        return new self(static fn (JournalBuilder $query) => self::readActiveFor($query, $target));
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
    public static function lockedActiveAuthorizedFor(StackTarget $target): self
    {
        return new self(static fn (JournalBuilder $query) => self::readLockedActiveAuthorizedFor($query, $target));
    }

    /**
     * @param  JournalBuilder<AgentStackRecord>  $query
     * @return Option<AgentStackRecord>
     */
    private static function readLockedActiveAuthorizedFor(JournalBuilder $query, StackTarget $target): Option
    {
        $record = $query->locked()->authorizedFor($target)->first();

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
    public static function lockedForHold(StackTarget $target): self
    {
        return new self(static fn (JournalBuilder $query) => self::readLockedForHold($query, $target));
    }

    /**
     * The stack of a target the caller was authorized for, locked, open or closed; a missing one is refused.
     *
     * @return AgentStackRecordResolver<AgentStackRecord>
     */
    public static function lockedKeptAuthorizedFor(StackTarget $target): self
    {
        return new self(static fn (JournalBuilder $query) => self::readLockedKeptAuthorizedFor($query, $target));
    }

    /**
     * @param  JournalBuilder<AgentStackRecord>  $query
     *
     * @throws StackMissing
     */
    private static function readLockedForHold(JournalBuilder $query, StackTarget $target): AgentStackRecord
    {
        $missing = StackMissing::throwing()->forTarget($target->description());

        return $query->acrossEveryAgent()->forTarget($target)->locked()->firstOr($missing);
    }

    /**
     * @param  JournalBuilder<AgentStackRecord>  $query
     *
     * @throws StackMissing
     */
    private static function readLockedKeptAuthorizedFor(JournalBuilder $query, StackTarget $target): AgentStackRecord
    {
        $missing = StackMissing::throwing()->forTarget($target->description());

        return $query->authorizedFor($target)->locked()->firstOr($missing);
    }

    /**
     * The stack the target is authorized for.
     *
     * @return ScopedRecords<AgentStackRecord, AgentStackRecordResolver<AgentStackRecord> & RecordResolver<AgentStackRecord>, AgentStackRecordResolver<Option<AgentStackRecord>> & OptionResolver<AgentStackRecord>, AgentStackRecordResolver<Collection<int, AgentStackRecord>> & CollectionResolver<AgentStackRecord>, AgentStackRecordResolver<LengthAwarePaginator<int, AgentStackRecord>> & PaginatorResolver<AgentStackRecord>>
     */
    protected static function scopeAuthorizedFor(StackTarget $target): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->authorizedFor($target));
    }

    /**
     * The open stacks that tick, from this stack on, oldest first, at most this many.
     *
     * @return ScopedRecords<AgentStackRecord, AgentStackRecordResolver<AgentStackRecord> & RecordResolver<AgentStackRecord>, AgentStackRecordResolver<Option<AgentStackRecord>> & OptionResolver<AgentStackRecord>, AgentStackRecordResolver<Collection<int, AgentStackRecord>> & CollectionResolver<AgentStackRecord>, AgentStackRecordResolver<LengthAwarePaginator<int, AgentStackRecord>> & PaginatorResolver<AgentStackRecord>>
     */
    protected static function scopeTickingOpenFrom(string $stackId, int $limit): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->tickingOpen()
            ->fromKey($stackId)
            ->oldestFirst()
            ->limit($limit));
    }
}
