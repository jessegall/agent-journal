<?php

declare(strict_types=1);

namespace Domain\Questions\Resolvers;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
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
 * @method QuestionResolver<Question> one(string $id)
 * @method QuestionResolver<Option<Question>> option(string $id)
 * @method QuestionResolver collection(string ...$ids)
 * @method QuestionResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection unansweredNewestFirst(int $limit)
 *
 * @phpstan-method QuestionResolver<Collection<int, Question>> collection(string ...$ids)
 * @phpstan-method QuestionResolver<LengthAwarePaginator<int, Question>> paginator(RecordPage $page, string ...$ids)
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
     * The unanswered questions, newest first, at most the limit.
     *
     * @return ScopedRecordSelection<Question>
     */
    protected static function scopeUnansweredNewestFirst(int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->unansweredNewestFirst()->limit($limit));
    }
}
