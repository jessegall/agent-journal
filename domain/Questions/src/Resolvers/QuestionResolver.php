<?php

declare(strict_types=1);

namespace Domain\Questions\Resolvers;

use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use Domain\Questions\Models\Question;
use Domain\Questions\Resolvers\Generated\QuestionResolverMakers;

/**
 * The Question records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in QuestionResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<Question>
 */
class QuestionResolver extends ModelResolver implements ResolvesRecordsContract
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
    public static function lockedById(string $id): self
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
}
