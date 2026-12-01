<?php

declare(strict_types=1);

namespace App\Problems;

use App\Access\Contracts\JournalAdmission;
use App\Models\Problems\Problem;
use App\Models\Problems\ProblemIgnore;
use App\Problems\Exceptions\ProblemRefused;
use App\Problems\Values\ProblemVersion;
use App\Support\ActorReference;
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
        private JournalAdmission $admission,
    ) {}

    /**
     * Hides the problem the owner saw, at its current fingerprint.
     *
     * @throws ProblemRefused
     */
    public function ignore(ActorReference $owner, ProblemVersion $shown): void
    {
        $problem = $this->current($shown);
        $ignore = ProblemIgnore::query()->byActor($owner)->forProblem($problem)->first();

        if ($ignore === null) {
            ProblemIgnore::create($problem, $owner);

            return;
        }

        $ignore->accept($problem);
    }

    /**
     * Shows the problem again: only the owner's ignore of it goes.
     *
     * @throws ProblemRefused
     */
    public function show(ActorReference $owner, ProblemVersion $shown): void
    {
        $problem = $this->current($shown);
        $ignore = ProblemIgnore::query()->byActor($owner)->forProblem($problem)->first();

        if ($ignore !== null) {
            $ignore->show();
        }
    }

    /**
     * Shows every problem the owner hid again; other owners' ignores stay.
     */
    public function showAll(ActorReference $owner): void
    {
        ProblemIgnore::query()->byActor($owner)->chunkById(
            self::CHUNK_LIMIT,
            fn (Collection $ignores) => $ignores->each(fn (ProblemIgnore $ignore) => $ignore->show()),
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
        $problem = Problem::findLockedById($shown->id);
        $problem->assertCurrent($shown->version);

        return $problem;
    }
}
