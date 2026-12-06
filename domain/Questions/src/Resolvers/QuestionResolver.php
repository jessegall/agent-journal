<?php

declare(strict_types=1);

namespace Domain\Questions\Resolvers;

use App\Resolvers\Contracts\TargetResolver;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Questions\Models\Question;
use Domain\Questions\Resolvers\Generated\QuestionResolverMakers;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The Question records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in QuestionResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements TargetResolver<Question>
 *
 * @method QuestionResolver oneById(string $id)
 * @method QuestionResolver optionalById(string $id)
 * @method QuestionResolver manyById(string ...$ids)
 * @method QuestionResolver pageById(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection unansweredNewestFirst(int $limit)
 */
class QuestionResolver extends ModelResolver implements TargetResolver
{
    /**
     * @use QuestionResolverMakers<T>
     */
    use QuestionResolverMakers;

    /**
     * The unanswered questions, newest first, at most the limit.
     *
     * @return ScopedRecordSelection<Question, QuestionResolver<Question> & RecordResolver<Question>, QuestionResolver<Option<Question>> & OptionResolver<Question>, QuestionResolver<Collection<int, Question>> & CollectionResolver<Question>, QuestionResolver<LengthAwarePaginator<int, Question>> & PaginatorResolver<Question>>
     */
    protected static function scopeUnansweredNewestFirst(int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->unansweredNewestFirst()->limit($limit));
    }
}
