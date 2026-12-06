<?php

declare(strict_types=1);

namespace Domain\Questions\Resolvers;

use App\Actors\ActorReference;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\ScopedRecords;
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
 * @implements ResolvesRecordsContract<QuestionAnswerNotice>
 *
 * @method static ScopedRecords<QuestionAnswerNotice, QuestionAnswerNoticeResolver<QuestionAnswerNotice> & RecordResolver<QuestionAnswerNotice>, QuestionAnswerNoticeResolver<Option<QuestionAnswerNotice>> & OptionResolver<QuestionAnswerNotice>, QuestionAnswerNoticeResolver<Collection<int, QuestionAnswerNotice>> & CollectionResolver<QuestionAnswerNotice>, QuestionAnswerNoticeResolver<LengthAwarePaginator<int, QuestionAnswerNotice>> & PaginatorResolver<QuestionAnswerNotice>> ofQuestion(Question $question)
 * @method static ScopedRecords<QuestionAnswerNotice, QuestionAnswerNoticeResolver<QuestionAnswerNotice> & RecordResolver<QuestionAnswerNotice>, QuestionAnswerNoticeResolver<Option<QuestionAnswerNotice>> & OptionResolver<QuestionAnswerNotice>, QuestionAnswerNoticeResolver<Collection<int, QuestionAnswerNotice>> & CollectionResolver<QuestionAnswerNotice>, QuestionAnswerNoticeResolver<LengthAwarePaginator<int, QuestionAnswerNotice>> & PaginatorResolver<QuestionAnswerNotice>> undeliveredFor(ActorReference $recipient, int $limit)
 */
class QuestionAnswerNoticeResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use QuestionAnswerNoticeResolverMakers<T>
     */
    use QuestionAnswerNoticeResolverMakers;

    /**
     * The question's answer notice; none before it.
     *
     * @return ScopedRecords<QuestionAnswerNotice, QuestionAnswerNoticeResolver<QuestionAnswerNotice> & RecordResolver<QuestionAnswerNotice>, QuestionAnswerNoticeResolver<Option<QuestionAnswerNotice>> & OptionResolver<QuestionAnswerNotice>, QuestionAnswerNoticeResolver<Collection<int, QuestionAnswerNotice>> & CollectionResolver<QuestionAnswerNotice>, QuestionAnswerNoticeResolver<LengthAwarePaginator<int, QuestionAnswerNotice>> & PaginatorResolver<QuestionAnswerNotice>>
     */
    protected static function scopeOfQuestion(Question $question): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofQuestion($question->id));
    }

    /**
     * The answer notices not yet delivered to the recipient, at most the limit.
     *
     * @return ScopedRecords<QuestionAnswerNotice, QuestionAnswerNoticeResolver<QuestionAnswerNotice> & RecordResolver<QuestionAnswerNotice>, QuestionAnswerNoticeResolver<Option<QuestionAnswerNotice>> & OptionResolver<QuestionAnswerNotice>, QuestionAnswerNoticeResolver<Collection<int, QuestionAnswerNotice>> & CollectionResolver<QuestionAnswerNotice>, QuestionAnswerNoticeResolver<LengthAwarePaginator<int, QuestionAnswerNotice>> & PaginatorResolver<QuestionAnswerNotice>>
     */
    protected static function scopeUndeliveredFor(ActorReference $recipient, int $limit): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->undeliveredFor($recipient)->limit($limit));
    }
}
