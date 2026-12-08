<?php

declare(strict_types=1);

namespace Domain\Questions\Resolvers;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Questions\Models\Question;
use Domain\Questions\Resolvers\Scopes\QuestionResolverScopes;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The Question records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Question>
 */
class QuestionResolver extends ModelResolver
{
    use QuestionResolverScopes;

    /**
     * @return class-string<Question>
     */
    public static function modelClass(): string
    {
        return Question::class;
    }

    /**
     * The Question of the id; a missing one is refused by name.
     *
     * @return QuestionResolver<Question>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The Question of the id, or none.
     *
     * @return QuestionResolver<Option<Question>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every Question of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return QuestionResolver<Collection<int, Question>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * The unanswered questions, newest first, at most the limit.
     *
     * @return ScopedRecordSelection<Question>
     */
    public static function unansweredNewestFirst(int $limit): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->unansweredNewestFirst()->limit($limit));
    }
}
