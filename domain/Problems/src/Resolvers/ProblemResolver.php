<?php

declare(strict_types=1);

namespace Domain\Problems\Resolvers;

use App\Actors\ActorReference;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\ScopedRecords;
use Domain\Problems\Data\ProblemSubject;
use Domain\Problems\Enums\ProblemStatus;
use Domain\Problems\Models\Problem;
use Domain\Problems\Resolvers\Generated\ProblemResolverMakers;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The Problem records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in ProblemResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<Problem>
 *
 * @method static ScopedRecords<Problem, ProblemResolver<Problem> & RecordResolver<Problem>, ProblemResolver<Option<Problem>> & OptionResolver<Problem>, ProblemResolver<Collection<int, Problem>> & CollectionResolver<Problem>, ProblemResolver<LengthAwarePaginator<int, Problem>> & PaginatorResolver<Problem>> active(ProblemSubject $subject)
 */
class ProblemResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use ProblemResolverMakers<T>
     */
    use ProblemResolverMakers;

    /**
     * The subject's active occurrence, locked for update; none when the subject has no open problem.
     *
     * @return ScopedRecords<Problem, ProblemResolver<Problem> & RecordResolver<Problem>, ProblemResolver<Option<Problem>> & OptionResolver<Problem>, ProblemResolver<Collection<int, Problem>> & CollectionResolver<Problem>, ProblemResolver<LengthAwarePaginator<int, Problem>> & PaginatorResolver<Problem>>
     */
    protected static function scopeActive(ProblemSubject $subject): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->activeFor($subject));
    }

    /**
     * Whether the message is a problem handoff sent to the reader.
     *
     * @return ProblemResolver<bool>
     */
    public static function isHandoffMessage(ActorReference $reader, string $messageId): self
    {
        return new self(static fn (JournalBuilder $query) => self::readIsHandoffMessage($query, $reader, $messageId));
    }

    /**
     * @param  JournalBuilder<Problem>  $query
     */
    private static function readIsHandoffMessage(JournalBuilder $query, ActorReference $reader, string $messageId): bool
    {
        return $query->handedTo($reader)->withMessage($messageId)->exists();
    }

    /**
     * How many problems closed with this status.
     *
     * @return ProblemResolver<int>
     */
    public static function countClosedAs(ProblemStatus $status): self
    {
        return new self(static fn (JournalBuilder $query) => self::readCountClosedAs($query, $status));
    }

    /**
     * @param  JournalBuilder<Problem>  $query
     */
    private static function readCountClosedAs(JournalBuilder $query, ProblemStatus $status): int
    {
        return $query->closedAs($status)->count();
    }

    /**
     * How many active problems the owner hid.
     *
     * @return ProblemResolver<int>
     */
    public static function countHiddenFrom(ActorReference $owner): self
    {
        return new self(static fn (JournalBuilder $query) => self::readCountHiddenFrom($query, $owner));
    }

    /**
     * @param  JournalBuilder<Problem>  $query
     */
    private static function readCountHiddenFrom(JournalBuilder $query, ActorReference $owner): int
    {
        return $query->active()->hiddenFrom($owner)->count();
    }

    /**
     * Which of these keys an active problem holds.
     *
     * @param  list<string>  $keys
     * @return ProblemResolver<list<string>>
     */
    public static function activeKeysAmong(array $keys): self
    {
        return new self(static fn (JournalBuilder $query) => self::readActiveKeysAmong($query, $keys));
    }

    /**
     * @param  JournalBuilder<Problem>  $query
     * @param  list<string>  $keys
     * @return list<string>
     */
    private static function readActiveKeysAmong(JournalBuilder $query, array $keys): array
    {
        $activeKeys = $query->active()->ofActiveKeys($keys)->pluck('active_key')->all();

        return array_values(array_map(strval(...), $activeKeys));
    }
}
