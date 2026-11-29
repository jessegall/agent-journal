<?php

declare(strict_types=1);

namespace App\Models\Problems;

use App\Concerns\BoundedReads;
use App\Concerns\Linkable;
use App\Concerns\RaisesEvents;
use App\Contracts\Events\EventSource;
use App\Events\Problems\ProblemPreferencesChanged;
use App\Models\Support\HasActorColumns;
use App\Models\Support\JournalModel;
use App\Records\Contracts\ReadableModel;
use App\Support\ActorReference;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * An owner hid one problem as it was when they saw it: the ignore holds while the problem keeps that fingerprint.
 *
 * @property string $id
 * @property string $problem_id
 * @property string $actor_type
 * @property string $actor_id
 * @property string $fingerprint
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @mixin \Eloquent
 */
final class ProblemIgnore extends JournalModel implements EventSource, ReadableModel
{
    use BoundedReads;
    use HasActorColumns;
    use Linkable;
    use RaisesEvents;

    // ----------[ Constructors ]----------

    /**
     * The owner ignores the problem at its current fingerprint.
     */
    public static function create(Problem $problem, ActorReference $owner): self
    {
        $ignore = new self();
        $ignore->problem_id = $problem->id;
        $ignore->actor_type = $owner->actorType();
        $ignore->actor_id = $owner->actorId();
        $ignore->fingerprint = $problem->fingerprint;
        $ignore->saveAndAssert();
        $ignore->raise(new ProblemPreferencesChanged($owner));

        return $ignore;
    }

    // ----------[ Mutations ]----------

    /**
     * The owner ignores the problem again at its current fingerprint; the same fingerprint changes nothing.
     */
    public function accept(Problem $problem): void
    {
        if ($this->fingerprint === $problem->fingerprint) {
            return;
        }

        $this->fingerprint = $problem->fingerprint;
        $this->saveAndAssert();
        $this->raise(new ProblemPreferencesChanged($this->actor()));
    }

    /**
     * The owner shows the problem again.
     */
    public function show(): void
    {
        $owner = $this->actor();
        $this->deleteAndAssert();
        $this->raise(new ProblemPreferencesChanged($owner));
    }

    // ----------[ Scopes ]----------

    /**
     * The ignores the owner made.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function madeBy(Builder $query, ActorReference $owner): void
    {
        $query->where('actor_type', $owner->actorType())->where('actor_id', $owner->actorId());
    }

    /**
     * The ignores made on the fingerprint their problem has now, inside a query of problems.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function onTheProblemsFingerprint(Builder $query): void
    {
        $query->whereColumn('problem_ignores.fingerprint', 'problems.fingerprint');
    }

    /**
     * The ignore of this problem.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forProblem(Builder $query, Problem $problem): void
    {
        $query->where('problem_id', $problem->id);
    }

    /**
     * The ignores made on this fingerprint; a problem whose fingerprint changed is no longer hidden by them.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forFingerprint(Builder $query, string $fingerprint): void
    {
        $query->where('fingerprint', $fingerprint);
    }
}
