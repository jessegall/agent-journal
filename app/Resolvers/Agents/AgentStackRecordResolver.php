<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Agents\Models\AgentStackRecord;
use App\Models\Support\JournalBuilder;
use App\Resolvers\Agents\Scopes\AgentStackRecordResolverScopes;
use App\Resolvers\Exceptions\StackMissing;
use App\States\Data\StackTarget;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The AgentStackRecord records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, AgentStackRecord>
 */
class AgentStackRecordResolver extends ModelResolver
{
    use AgentStackRecordResolverScopes;

    /**
     * @return class-string<AgentStackRecord>
     */
    public static function modelClass(): string
    {
        return AgentStackRecord::class;
    }

    /**
     * The AgentStackRecord of the id; a missing one is refused by name.
     *
     * @return AgentStackRecordResolver<AgentStackRecord>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The AgentStackRecord of the id, or none.
     *
     * @return AgentStackRecordResolver<Option<AgentStackRecord>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every AgentStackRecord of the ids, in key order; a missing one is refused by name.
     *
     * @return AgentStackRecordResolver<Collection<int, AgentStackRecord>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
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
     * The active stack of the target, locked for this transaction.
     *
     * @return AgentStackRecordResolver<AgentStackRecord>
     */
    public static function openFor(StackTarget $target): self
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
    public static function openAuthorizedFor(StackTarget $target): self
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
    public static function activeFor(StackTarget $target): self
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

        return self::activeRecord($record);
    }

    /**
     * The active stack of a target the caller was authorized for, locked; none when it is missing or closed.
     *
     * @return AgentStackRecordResolver<Option<AgentStackRecord>>
     */
    public static function activeAuthorizedFor(StackTarget $target): self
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

        return self::activeRecord($record);
    }

    /** @return Option<AgentStackRecord> */
    private static function activeRecord(AgentStackRecord|null $record = null): Option
    {
        return Option::fromValue($record)->filter(fn (AgentStackRecord $candidate) => $candidate->isActive());
    }

    /**
     * The stack the target is authorized for.
     *
     * @return ScopedRecordSelection<AgentStackRecord>
     */
    public static function authorizedFor(StackTarget $target): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->authorizedFor($target));
    }

    /**
     * The open stacks that tick, from this stack on, oldest first, at most this many.
     *
     * @return ScopedRecordSelection<AgentStackRecord>
     */
    public static function tickingOpenFrom(string $stackId, int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->tickingOpen()
            ->fromKey($stackId)
            ->oldestFirst()
            ->limit($limit));
    }
}
