<?php

declare(strict_types=1);

namespace Domain\Sequences\Repositories\Support;

use App\Actors\ActorReference;
use App\Actors\Exceptions\CrossOwnerReadRefused;
use App\States\Data\StackTarget;
use Domain\Sequences\Exceptions\SequenceRunMissing;
use Domain\Sequences\Models\SequenceRun;
use Illuminate\Database\Eloquent\Builder;

/**
 * The named reads of sequence runs the Sequences domain answers for: the calling agent's own, and one the journal
 * started.
 */
final readonly class SequenceRunReader
{
    public function get(string $runId): SequenceRun
    {
        return SequenceRun::query()->forActor()->findOr($runId, SequenceRunMissing::throwing()->forId($runId));
    }

    /**
     * The run of this number, when the caller may read it.
     *
     * @throws SequenceRunMissing
     */
    public function numbered(int $number): SequenceRun
    {
        return SequenceRun::query()->forActor()->numberedInJournal($number)->firstOr(
            SequenceRunMissing::throwing()->forNumber($number),
        );
    }

    /**
     * The runs of these ids the actor may read, by id, in one read.
     *
     * @param  list<string>  $ids
     * @return array<string, SequenceRun>
     */
    public function many(array $ids): array
    {
        return SequenceRun::query()->forActor()->whereKey($ids)->get()->keyBy('id')->all();
    }

    /**
     * The actors whose runs the caller may read: every follower, for a caller that may read across owners.
     *
     * @return list<ActorReference>
     *
     * @throws CrossOwnerReadRefused
     */
    public function followers(): array
    {
        return SequenceRun::resolveFollowers();
    }

    /**
     * The runs this actor follows, newest first, for a caller that may read across owners.
     *
     * @return Builder<SequenceRun>
     *
     * @throws CrossOwnerReadRefused
     */
    public function runsOf(ActorReference $follower): Builder
    {
        return SequenceRun::query()->acrossOwners()->followedBy($follower)->newestFirst();
    }

    /**
     * The journal's own read of a run it started for an agent, outside that agent's requests.
     */
    public function followedBy(StackTarget $target, string $runId): SequenceRun
    {
        return $this->heldBy($target->actorReference(), $runId);
    }

    /**
     * The journal's own read of a run the agent follows, by the agent alone.
     */
    public function heldBy(ActorReference $follower, string $runId): SequenceRun
    {
        return SequenceRun::query()
            ->ownedBy($follower)
            ->findOr($runId, SequenceRunMissing::throwing()->forId($runId));
    }
}
