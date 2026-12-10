<?php

declare(strict_types=1);

namespace Domain\Questions\Resolvers;

use App\Support\Resolver\ModelResolver;
use Domain\Questions\Models\Question;
use Domain\Questions\Resolvers\Concerns\QuestionResolverIdeSupport;
use Domain\Questions\Resolvers\Scopes\QuestionResolverScopes;
use PhpOption\Option;
use Illuminate\Support\Collection;
use App\Support\Resolver\Enums\ReadLock;
use App\Actors\ActorReference;
use Carbon\CarbonImmutable;

/**
 * The Question records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Question>
 *
 * Written by php tools/refactor resolver-methods:
 * @method static QuestionResolver<Question> one(string $id)
 * @method static QuestionResolver<Option<Question>> option(string $id)
 * @method static QuestionResolver<Collection<int, Question>> collection(string|iterable ...$ids)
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
}
