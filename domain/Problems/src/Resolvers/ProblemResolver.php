<?php

declare(strict_types=1);

namespace Domain\Problems\Resolvers;

use App\Actors\ActorReference;
use App\Resolvers\Contracts\SubjectResolver;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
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
 * @implements SubjectResolver<Problem>
 *
 * @method static ProblemResolver<Problem> & RecordResolver<Problem> oneById(string $id)
 * @method static ProblemResolver<Option<Problem>> & OptionResolver<Problem> optionalById(string $id)
 * @method static ProblemResolver<Collection<int, Problem>> & CollectionResolver<Problem> manyById(string ...$ids)
 * @method static ProblemResolver<LengthAwarePaginator<int, Problem>> & PaginatorResolver<Problem> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<Problem, ProblemResolver<Problem> & RecordResolver<Problem>, ProblemResolver<Option<Problem>> & OptionResolver<Problem>, ProblemResolver<Collection<int, Problem>> & CollectionResolver<Problem>, ProblemResolver<LengthAwarePaginator<int, Problem>> & PaginatorResolver<Problem>> active(ProblemSubject $subject)
 * @method static ProblemResolver<bool> isHandoffMessage(ActorReference $reader, string $messageId)
 * @method static ProblemResolver<int> countClosedAs(ProblemStatus $status)
 * @method static ProblemResolver<int> countHiddenFrom(ActorReference $owner)
 * @method static ProblemResolver<list<string>> activeKeysAmong(list<string> $keys)
 */
class ProblemResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use ProblemResolverMakers<T>
     */
    use ProblemResolverMakers;

    /**
     * The subject's active occurrence, locked for update; none when the subject has no open problem.
     *
     * @return ScopedRecordSelection<Problem, ProblemResolver<Problem> & RecordResolver<Problem>, ProblemResolver<Option<Problem>> & OptionResolver<Problem>, ProblemResolver<Collection<int, Problem>> & CollectionResolver<Problem>, ProblemResolver<LengthAwarePaginator<int, Problem>> & PaginatorResolver<Problem>>
     */
    protected static function scopeActive(ProblemSubject $subject): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->activeFor($subject));
    }

    /**
     * Whether the message is a problem handoff sent to the reader.
     *
     * @return ProblemResolver<bool>
     */
    protected static function scopeIsHandoffMessage(ActorReference $reader, string $messageId): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readIsHandoffMessage($query, $reader, $messageId));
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
    protected static function scopeCountClosedAs(ProblemStatus $status): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readCountClosedAs($query, $status));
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
    protected static function scopeCountHiddenFrom(ActorReference $owner): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readCountHiddenFrom($query, $owner));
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
    protected static function scopeActiveKeysAmong(array $keys): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readActiveKeysAmong($query, $keys));
    }

    /**
     * @param  JournalBuilder<Problem>  $query
     * @param  list<string>  $keys
     * @return list<string>
     */
    private static function readActiveKeysAmong(JournalBuilder $query, array $keys): array
    {
        $activeKeys = $query->active()->ofActiveKeys($keys)->pluck('active_key')->all();

        return self::idsOf($activeKeys);
    }
}
