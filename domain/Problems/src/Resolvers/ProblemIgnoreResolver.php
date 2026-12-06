<?php

declare(strict_types=1);

namespace Domain\Problems\Resolvers;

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
use Domain\Problems\Models\Problem;
use Domain\Problems\Models\ProblemIgnore;
use Domain\Problems\Resolvers\Generated\ProblemIgnoreResolverMakers;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ProblemIgnore records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in ProblemIgnoreResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<ProblemIgnore>
 *
 * @method static ProblemIgnoreResolver<ProblemIgnore> & RecordResolver<ProblemIgnore> oneById(string $id)
 * @method static ProblemIgnoreResolver<Option<ProblemIgnore>> & OptionResolver<ProblemIgnore> optionalById(string $id)
 * @method static ProblemIgnoreResolver<Collection<int, ProblemIgnore>> & CollectionResolver<ProblemIgnore> manyById(string ...$ids)
 * @method static ProblemIgnoreResolver<LengthAwarePaginator<int, ProblemIgnore>> & PaginatorResolver<ProblemIgnore> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<ProblemIgnore, ProblemIgnoreResolver<ProblemIgnore> & RecordResolver<ProblemIgnore>, ProblemIgnoreResolver<Option<ProblemIgnore>> & OptionResolver<ProblemIgnore>, ProblemIgnoreResolver<Collection<int, ProblemIgnore>> & CollectionResolver<ProblemIgnore>, ProblemIgnoreResolver<LengthAwarePaginator<int, ProblemIgnore>> & PaginatorResolver<ProblemIgnore>> forOwnerForProblem(ActorReference $owner, Problem $problem)
 * @method static ProblemIgnoreResolver<bool> isIgnoredBy(Problem $problem, ActorReference $owner)
 */
class ProblemIgnoreResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use ProblemIgnoreResolverMakers<T>
     */
    use ProblemIgnoreResolverMakers;

    /**
     * The owner's ignore of this problem.
     *
     * @return ScopedRecordSelection<ProblemIgnore, ProblemIgnoreResolver<ProblemIgnore> & RecordResolver<ProblemIgnore>, ProblemIgnoreResolver<Option<ProblemIgnore>> & OptionResolver<ProblemIgnore>, ProblemIgnoreResolver<Collection<int, ProblemIgnore>> & CollectionResolver<ProblemIgnore>, ProblemIgnoreResolver<LengthAwarePaginator<int, ProblemIgnore>> & PaginatorResolver<ProblemIgnore>>
     */
    protected static function scopeForOwnerForProblem(ActorReference $owner, Problem $problem): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->byActor($owner)->forProblem($problem));
    }

    /**
     * Whether the owner hid the problem as it is now; a changed fingerprint shows it again.
     *
     * @return ProblemIgnoreResolver<bool>
     */
    protected static function scopeIsIgnoredBy(Problem $problem, ActorReference $owner): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readIsIgnoredBy($query, $problem, $owner));
    }

    /**
     * @param  JournalBuilder<ProblemIgnore>  $query
     */
    private static function readIsIgnoredBy(JournalBuilder $query, Problem $problem, ActorReference $owner): bool
    {
        return $query->byActor($owner)->forProblem($problem)->forDigest($problem->fingerprint)->exists();
    }
}
