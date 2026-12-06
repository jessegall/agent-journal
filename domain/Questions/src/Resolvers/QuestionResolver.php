<?php

declare(strict_types=1);

namespace Domain\Questions\Resolvers;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Questions\Models\Question;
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
 * @method QuestionResolver one(string $id)
 * @method QuestionResolver option(string $id)
 * @method QuestionResolver collection(string ...$ids)
 * @method QuestionResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection unansweredNewestFirst(int $limit)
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
