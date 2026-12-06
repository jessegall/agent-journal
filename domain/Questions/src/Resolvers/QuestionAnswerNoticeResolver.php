<?php

declare(strict_types=1);

namespace Domain\Questions\Resolvers;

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
use Domain\Questions\Models\Question;
use Domain\Questions\Models\QuestionAnswerNotice;
use Domain\Questions\Resolvers\Generated\QuestionAnswerNoticeResolverMakers;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The QuestionAnswerNotice records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in QuestionAnswerNoticeResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<QuestionAnswerNotice>
 *
 * @method static QuestionAnswerNoticeResolver<QuestionAnswerNotice> & RecordResolver<QuestionAnswerNotice> oneById(string $id)
 * @method static QuestionAnswerNoticeResolver<Option<QuestionAnswerNotice>> & OptionResolver<QuestionAnswerNotice> optionalById(string $id)
 * @method static QuestionAnswerNoticeResolver<Collection<int, QuestionAnswerNotice>> & CollectionResolver<QuestionAnswerNotice> manyById(string ...$ids)
 * @method static QuestionAnswerNoticeResolver<LengthAwarePaginator<int, QuestionAnswerNotice>> & PaginatorResolver<QuestionAnswerNotice> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<QuestionAnswerNotice, QuestionAnswerNoticeResolver<QuestionAnswerNotice> & RecordResolver<QuestionAnswerNotice>, QuestionAnswerNoticeResolver<Option<QuestionAnswerNotice>> & OptionResolver<QuestionAnswerNotice>, QuestionAnswerNoticeResolver<Collection<int, QuestionAnswerNotice>> & CollectionResolver<QuestionAnswerNotice>, QuestionAnswerNoticeResolver<LengthAwarePaginator<int, QuestionAnswerNotice>> & PaginatorResolver<QuestionAnswerNotice>> forQuestion(Question $question)
 * @method static ScopedRecordSelection<QuestionAnswerNotice, QuestionAnswerNoticeResolver<QuestionAnswerNotice> & RecordResolver<QuestionAnswerNotice>, QuestionAnswerNoticeResolver<Option<QuestionAnswerNotice>> & OptionResolver<QuestionAnswerNotice>, QuestionAnswerNoticeResolver<Collection<int, QuestionAnswerNotice>> & CollectionResolver<QuestionAnswerNotice>, QuestionAnswerNoticeResolver<LengthAwarePaginator<int, QuestionAnswerNotice>> & PaginatorResolver<QuestionAnswerNotice>> undeliveredFor(ActorReference $recipient, int $limit)
 */
class QuestionAnswerNoticeResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use QuestionAnswerNoticeResolverMakers<T>
     */
    use QuestionAnswerNoticeResolverMakers;

    /**
     * The question's answer notice; none before it.
     *
     * @return ScopedRecordSelection<QuestionAnswerNotice, QuestionAnswerNoticeResolver<QuestionAnswerNotice> & RecordResolver<QuestionAnswerNotice>, QuestionAnswerNoticeResolver<Option<QuestionAnswerNotice>> & OptionResolver<QuestionAnswerNotice>, QuestionAnswerNoticeResolver<Collection<int, QuestionAnswerNotice>> & CollectionResolver<QuestionAnswerNotice>, QuestionAnswerNoticeResolver<LengthAwarePaginator<int, QuestionAnswerNotice>> & PaginatorResolver<QuestionAnswerNotice>>
     */
    protected static function scopeForQuestion(Question $question): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofQuestion($question->id));
    }

    /**
     * The answer notices not yet delivered to the recipient, at most the limit.
     *
     * @return ScopedRecordSelection<QuestionAnswerNotice, QuestionAnswerNoticeResolver<QuestionAnswerNotice> & RecordResolver<QuestionAnswerNotice>, QuestionAnswerNoticeResolver<Option<QuestionAnswerNotice>> & OptionResolver<QuestionAnswerNotice>, QuestionAnswerNoticeResolver<Collection<int, QuestionAnswerNotice>> & CollectionResolver<QuestionAnswerNotice>, QuestionAnswerNoticeResolver<LengthAwarePaginator<int, QuestionAnswerNotice>> & PaginatorResolver<QuestionAnswerNotice>>
     */
    protected static function scopeUndeliveredFor(ActorReference $recipient, int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->undeliveredFor($recipient)->limit($limit));
    }
}
