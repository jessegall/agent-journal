<?php

declare(strict_types=1);

namespace Domain\Problems\Resolvers;

use App\Actors\ActorReference;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\ScopedRecords;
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
 * @implements ResolvesRecordsContract<ProblemIgnore>
 *
 * @method static ScopedRecords<ProblemIgnore, ProblemIgnoreResolver<ProblemIgnore> & RecordResolver<ProblemIgnore>, ProblemIgnoreResolver<Option<ProblemIgnore>> & OptionResolver<ProblemIgnore>, ProblemIgnoreResolver<Collection<int, ProblemIgnore>> & CollectionResolver<ProblemIgnore>, ProblemIgnoreResolver<LengthAwarePaginator<int, ProblemIgnore>> & PaginatorResolver<ProblemIgnore>> ofOwnerForProblem(ActorReference $owner, Problem $problem)
 */
class ProblemIgnoreResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use ProblemIgnoreResolverMakers<T>
     */
    use ProblemIgnoreResolverMakers;

    /**
     * The owner's ignore of this problem.
     *
     * @return ScopedRecords<ProblemIgnore, ProblemIgnoreResolver<ProblemIgnore> & RecordResolver<ProblemIgnore>, ProblemIgnoreResolver<Option<ProblemIgnore>> & OptionResolver<ProblemIgnore>, ProblemIgnoreResolver<Collection<int, ProblemIgnore>> & CollectionResolver<ProblemIgnore>, ProblemIgnoreResolver<LengthAwarePaginator<int, ProblemIgnore>> & PaginatorResolver<ProblemIgnore>>
     */
    protected static function scopeOfOwnerForProblem(ActorReference $owner, Problem $problem): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->byActor($owner)->forProblem($problem));
    }

    /**
     * Whether the owner hid the problem as it is now; a changed fingerprint shows it again.
     *
     * @return ProblemIgnoreResolver<bool>
     */
    public static function isIgnoredBy(Problem $problem, ActorReference $owner): self
    {
        return new self(static fn (JournalBuilder $query) => self::readIsIgnoredBy($query, $problem, $owner));
    }

    /**
     * @param  JournalBuilder<ProblemIgnore>  $query
     */
    private static function readIsIgnoredBy(JournalBuilder $query, Problem $problem, ActorReference $owner): bool
    {
        return $query->byActor($owner)->forProblem($problem)->forDigest($problem->fingerprint)->exists();
    }
}
