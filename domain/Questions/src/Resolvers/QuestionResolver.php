<?php

declare(strict_types=1);

namespace Domain\Questions\Resolvers;

use App\Actors\ActorReference;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\Delegates\PaginatorResolver;
use App\Support\Resolver\Enums\ReadLock;
use App\Support\Resolver\ModelResolver;
use Carbon\CarbonImmutable;
use Domain\Questions\Models\Question;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The Question records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Question>
 *
 * Written by php tools/refactor resolver-methods:
 *
 * @method QuestionResolver<T> byId(string $id)
 * @method QuestionResolver<T> byIds(list<string> $ids)
 * @method QuestionResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method QuestionResolver<T> ignoringMissing()
 * @method QuestionResolver<T> involving(ActorReference $actor)
 * @method QuestionResolver<T> inInboxOf(ActorReference $member)
 * @method QuestionResolver<T> targetedTo(ActorReference $recipient)
 * @method QuestionResolver<T> withWaitingAnswer(ActorReference $recipient, int $limit)
 * @method QuestionResolver<T> unansweredNewestFirst()
 * @method QuestionResolver<T> forInbox(string $inboxId)
 * @method QuestionResolver<T> acrossProjects()
 * @method QuestionResolver<T> createdBefore(CarbonImmutable $moment)
 * @method QuestionResolver<T> createdAfter(CarbonImmutable $moment)
 * @method QuestionResolver<T> oldestFirst()
 * @method QuestionResolver<T> newestFirst()
 * @method QuestionResolver<T> updatedSince(CarbonImmutable $moment)
 * @method QuestionResolver<T> ofInbox(string $inboxId)
 * @method QuestionResolver<T> ofProject(string $projectId)
 *
 * @deprecated
 */
class QuestionResolver extends ModelResolver
{
    /**
     * @return class-string<Question>
     */
    public static function modelClass(): string
    {
        return Question::class;
    }

    /**
     * The record of the id; a missing one is refused by name.
     *
     * @return QuestionResolver<Question>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The record of the id, or none.
     *
     * @return QuestionResolver<Option<Question>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every record of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return QuestionResolver<Collection<int, Question>>
     */
    public static function collection(string|array ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * One page of the records of the ids, the page the request asks for; a missing one is refused by name.
     *
     * @param  string|string[]  $ids
     * @return QuestionResolver<LengthAwarePaginator<int, Question>>
     */
    public static function paginator(string|array ...$ids): self
    {
        return self::delegateTo(PaginatorResolver::byId(...$ids));
    }
}
