<?php

declare(strict_types=1);

namespace Domain\Problems\Resolvers;

use App\Actors\ActorReference;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\Delegates\PaginatorResolver;
use App\Support\Resolver\Enums\ReadLock;
use App\Support\Resolver\ModelResolver;
use Carbon\CarbonImmutable;
use Domain\Problems\Data\ProblemSubject;
use Domain\Problems\Enums\ProblemSeverity;
use Domain\Problems\Models\Problem;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The Problem records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Problem>
 *
 * Written by php tools/refactor resolver-methods:
 *
 * @method ProblemResolver<T> byId(string $id)
 * @method ProblemResolver<T> byIds(list<string> $ids)
 * @method ProblemResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method ProblemResolver<T> ignoringMissing()
 * @method ProblemResolver<T> ofActiveKeys(list<string> $keys)
 * @method ProblemResolver<T> oldestFirst()
 * @method ProblemResolver<T> activeFor(ProblemSubject $subject)
 * @method ProblemResolver<T> active()
 * @method ProblemResolver<T> closedAsCleared()
 * @method ProblemResolver<T> closedAsFixed()
 * @method ProblemResolver<T> ignoredBy(ActorReference $owner)
 * @method ProblemResolver<T> open()
 * @method ProblemResolver<T> shownTo(ActorReference $owner)
 * @method ProblemResolver<T> hiddenFrom(ActorReference $owner)
 * @method ProblemResolver<T> withIgnoresBy(ActorReference $owner)
 * @method ProblemResolver<T> ofSeverity(ProblemSeverity $severity)
 * @method ProblemResolver<T> closedSince(CarbonImmutable $time, bool $isBefore)
 * @method ProblemResolver<T> handedTo(ActorReference $recipient)
 * @method ProblemResolver<T> withMessage(RecordIdentity $message)
 * @method ProblemResolver<T> selectHandoffMessage()
 * @method ProblemResolver<T> newestFirst()
 * @method ProblemResolver<T> latestClosedFirst()
 * @method ProblemResolver<T> createdBefore(CarbonImmutable $moment)
 * @method ProblemResolver<T> createdAfter(CarbonImmutable $moment)
 * @method ProblemResolver<T> updatedSince(CarbonImmutable $moment)
 *
 * @deprecated
 */
class ProblemResolver extends ModelResolver
{
    /**
     * @return class-string<Problem>
     */
    public static function modelClass(): string
    {
        return Problem::class;
    }

    /**
     * The record of the id; a missing one is refused by name.
     *
     * @return ProblemResolver<Problem>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return ProblemResolver<Option<Problem>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return ProblemResolver<Collection<int, Problem>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return ProblemResolver<LengthAwarePaginator<int, Problem>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
    }
}
