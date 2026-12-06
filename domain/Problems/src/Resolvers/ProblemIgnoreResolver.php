<?php

declare(strict_types=1);

namespace Domain\Problems\Resolvers;

use App\Actors\ActorReference;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Problems\Models\Problem;
use Domain\Problems\Models\ProblemIgnore;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ProblemIgnore records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ProblemIgnore>
 *
 * @method ProblemIgnoreResolver one(string $id)
 * @method ProblemIgnoreResolver option(string $id)
 * @method ProblemIgnoreResolver collection(string ...$ids)
 * @method ProblemIgnoreResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection forOwnerForProblem(ActorReference $owner, Problem $problem)
 * @method ProblemIgnoreResolver isIgnoredBy(Problem $problem, ActorReference $owner)
 */
class ProblemIgnoreResolver extends ModelResolver
{
    /**
     * @return class-string<ProblemIgnore>
     */
    public static function modelClass(): string
    {
        return ProblemIgnore::class;
    }

    /**
     * The owner's ignore of this problem.
     *
     * @return ScopedRecordSelection<ProblemIgnore>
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
