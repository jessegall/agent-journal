<?php

declare(strict_types=1);

namespace Domain\Questions\Resolvers;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Questions\Models\Question;
use Domain\Questions\Resolvers\Concerns\QuestionResolverIdeSupport;
use Domain\Questions\Resolvers\Scopes\QuestionResolverScopes;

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
    use QuestionResolverIdeSupport;
    use QuestionResolverScopes;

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
