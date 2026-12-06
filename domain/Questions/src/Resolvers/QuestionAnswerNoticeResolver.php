<?php

declare(strict_types=1);

namespace Domain\Questions\Resolvers;

use App\Actors\ActorReference;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Questions\Models\Question;
use Domain\Questions\Models\QuestionAnswerNotice;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The QuestionAnswerNotice records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, QuestionAnswerNotice>
 *
 * @method QuestionAnswerNoticeResolver one(string $id)
 * @method QuestionAnswerNoticeResolver option(string $id)
 * @method QuestionAnswerNoticeResolver collection(string ...$ids)
 * @method QuestionAnswerNoticeResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection forQuestion(Question $question)
 * @method ScopedRecordSelection undeliveredFor(ActorReference $recipient, int $limit)
 */
class QuestionAnswerNoticeResolver extends ModelResolver
{
    /**
     * @return class-string<QuestionAnswerNotice>
     */
    public static function modelClass(): string
    {
        return QuestionAnswerNotice::class;
    }

    /**
     * The question's answer notice; none before it.
     *
     * @return ScopedRecordSelection<QuestionAnswerNotice>
     */
    protected static function scopeForQuestion(Question $question): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofQuestion($question->id));
    }

    /**
     * The answer notices not yet delivered to the recipient, at most the limit.
     *
     * @return ScopedRecordSelection<QuestionAnswerNotice>
     */
    protected static function scopeUndeliveredFor(ActorReference $recipient, int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->undeliveredFor($recipient)->limit($limit));
    }
}
