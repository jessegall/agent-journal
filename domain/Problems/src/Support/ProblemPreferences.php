<?php

declare(strict_types=1);

namespace Domain\Problems\Support;

use App\Actors\ActorReference;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Problems\Dtos\ProblemVersion;
use Domain\Problems\Exceptions\ProblemRefused;
use Domain\Problems\Models\Problem;
use Domain\Problems\Models\ProblemIgnore;
use Domain\Problems\Resolvers\ProblemIgnoreResolver;
use Domain\Problems\Resolvers\ProblemResolver;
use Illuminate\Database\Eloquent\Collection;

/**
 * What the owner decided about problems: which ones they hid as they saw them, which types the journal fixes without
 * asking, and whether it fixes known problems at all. An ignore always wins; the general switch and a type's rule are
 * alternatives.
 */
final readonly class ProblemPreferences
{
    private const int CHUNK_LIMIT = 100;

    public function __construct(
        #[Resolver]
        private ProblemIgnoreResolver $problemIgnoreResolver,
        #[Resolver]
        private ProblemResolver $problemResolver,
    ) {}

    /**
     * Hides the problem the owner saw, at its current fingerprint.
     *
     * @throws ProblemRefused
     */
    public function ignore(ActorReference $owner, ProblemVersion $shown): void
    {
        $problem = $this->current($shown);
        $ignore = $this->problemIgnoreResolver->ofOwnerForProblem($owner, $problem)->optional()->resolve();

        if ($ignore->isEmpty()) {
            ProblemIgnore::create($problem, $owner);

            return;
        }

        $ignore->get()->accept($problem);
    }

    /**
     * Shows the problem again: only the owner's ignore of it goes.
     *
     * @throws ProblemRefused
     */
    public function show(ActorReference $owner, ProblemVersion $shown): void
    {
        $problem = $this->current($shown);
        $ignore = $this->problemIgnoreResolver->ofOwnerForProblem($owner, $problem)->optional()->resolve();
        $ignore->forAll(static fn (ProblemIgnore $kept) => $kept->show());
    }

    /**
     * Shows every problem the owner hid again; other owners' ignores stay.
     */
    public function showAll(ActorReference $owner): void
    {
        ProblemIgnore::query()->byActor($owner)->chunkById(
            self::CHUNK_LIMIT,
            $this->showEach(...),
        );
    }

    /**
     * Whether the owner hid the problem as it is now; a changed fingerprint shows it again.
     */
    public function isIgnored(Problem $problem, ActorReference $owner): bool
    {
        return ProblemIgnore::query()
            ->byActor($owner)
            ->forProblem($problem)
            ->forDigest($problem->fingerprint)
            ->exists();
    }

    /**
     * The problem the owner saw, locked, refused when it changed since.
     *
     * @throws ProblemRefused
     */
    private function current(ProblemVersion $shown): Problem
    {
        $problem = $this->problemResolver->ofId($shown->id)->locked()->one()->resolve();
        $problem->assertCurrent($shown->version);

        return $problem;
    }

    /**
     * @param  Collection<int, ProblemIgnore>  $ignores
     */
    private function showEach(Collection $ignores): void
    {
        $ignores->each(fn (ProblemIgnore $ignore) => $ignore->show());
    }
}
