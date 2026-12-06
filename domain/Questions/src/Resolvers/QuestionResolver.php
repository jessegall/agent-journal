<?php

declare(strict_types=1);

namespace Domain\Questions\Resolvers;

use App\Resolvers\Contracts\SubjectResolver;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecords;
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
 * @implements SubjectResolver<Question>
 *
 * @method static QuestionResolver<Question> & RecordResolver<Question> oneById(string $id)
 * @method static QuestionResolver<Option<Question>> & OptionResolver<Question> optionalById(string $id)
 * @method static QuestionResolver<Collection<int, Question>> & CollectionResolver<Question> manyById(string ...$ids)
 * @method static QuestionResolver<LengthAwarePaginator<int, Question>> & PaginatorResolver<Question> pageById(RecordPage $page, string ...$ids)
 * @method static QuestionResolver<Question> lockedById(string $id)
 * @method static ScopedRecords<Question, QuestionResolver<Question> & RecordResolver<Question>, QuestionResolver<Option<Question>> & OptionResolver<Question>, QuestionResolver<Collection<int, Question>> & CollectionResolver<Question>, QuestionResolver<LengthAwarePaginator<int, Question>> & PaginatorResolver<Question>> unansweredNewestFirst(int $limit)
 */
class QuestionResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use QuestionResolverMakers<T>
     */
    use QuestionResolverMakers;

    /**
     * The question with this id, locked.
     *
     * @return QuestionResolver<Question>
     */
    protected static function scopeLockedById(string $id): self
    {
        return new self(static fn (JournalBuilder $query) => self::readLockedById($query, $id));
    }

    /**
     * @param  JournalBuilder<Question>  $query
     */
    private static function readLockedById(JournalBuilder $query, string $id): Question
    {
        return $query->locked()->whereKey($id)->firstOrFail();
    }

    /**
     * The unanswered questions, newest first, at most the limit.
     *
     * @return ScopedRecords<Question, QuestionResolver<Question> & RecordResolver<Question>, QuestionResolver<Option<Question>> & OptionResolver<Question>, QuestionResolver<Collection<int, Question>> & CollectionResolver<Question>, QuestionResolver<LengthAwarePaginator<int, Question>> & PaginatorResolver<Question>>
     */
    protected static function scopeUnansweredNewestFirst(int $limit): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->unansweredNewestFirst()->limit($limit));
    }
}
