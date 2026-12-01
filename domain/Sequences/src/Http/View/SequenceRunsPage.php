<?php

declare(strict_types=1);

namespace Domain\Sequences\Http\View;

use App\Actors\Contracts\ActorLabels;
use App\Actors\Contracts\ActorVisibility;
use App\Actors\Exceptions\CrossOwnerReadRefused;
use App\Exceptions\InvalidActorText;
use App\Support\ActorReference;
use Domain\Sequences\Exceptions\SequenceRunMissing;
use Domain\Sequences\Http\Requests\SequenceRunsRequest;
use Domain\Sequences\Models\SequenceRun;
use Domain\Sequences\Resolvers\Support\SequenceRunReader;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Lazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The Runs page: a caller who may read every owner's runs sees a page of the chosen actor's runs, the first actor's
 * when none was chosen, with the run asked for beside it; anyone else reads only the run asked for. A run or list the
 * caller may not read is not found.
 */
#[TypeScript]
final class SequenceRunsPage extends Data
{
    public readonly Lazy|SequenceRunList|null $list;

    public readonly Lazy|SequenceRunRow|null $run;

    public function __construct(
        // ----------[ Dependencies ]----------

        #[Hidden, FromContainer(SequenceRunReader::class)]
        public readonly SequenceRunReader $runs,
        #[Hidden, FromContainer(ActorVisibility::class)]
        public readonly ActorVisibility $visibility,
        #[Hidden, FromContainer(ActorLabels::class)]
        public readonly ActorLabels $labels,
        #[Hidden, FromContainer(SequenceRunsRequest::class)]
        public readonly SequenceRunsRequest $request,

        // ----------[ Input ]----------

        public readonly int|null $runNumber = null,
    ) {
        $this->list = Lazy::closure(fn () => $this->resolveList());
        $this->run = Lazy::closure(fn () => $this->resolveRun());
    }

    // ----------[ Resolvers ]----------

    private function resolveRun(): SequenceRunRow|null
    {
        if ($this->runNumber === null) {
            return null;
        }

        return SequenceRunRow::fromRun($this->runNumbered($this->runNumber));
    }

    /**
     * None for a caller who reads only the run asked for, or for a run nobody follows.
     */
    private function resolveList(): SequenceRunList|null
    {
        $run = $this->runNumber === null ? null : $this->runNumbered($this->runNumber);

        if ($run !== null && (! $this->visibility->canReadAcrossOwners() || $run->actor_id === null)) {
            return null;
        }

        try {
            $followers = $this->runs->followers();

            $follower = match (true) {
                $this->request->hasFollower() => $this->request->follower(),
                $run !== null => $run->owningActor(),
                default => $followers[0] ?? null,
            };

            if ($follower === null) {
                return $this->noRuns();
            }

            return $this->listOf($followers, $follower);
        } catch (CrossOwnerReadRefused|InvalidActorText $refused) {
            throw new NotFoundHttpException(previous: $refused);
        }
    }

    /**
     * @param  list<ActorReference>  $followers
     */
    private function listOf(array $followers, ActorReference $follower): SequenceRunList
    {
        $page = $this->runs->runsOf($follower, $this->request->pageNumber());
        $names = $this->labels->labelsFor($followers);

        return new SequenceRunList(
            array_map(
                fn (ActorReference $each) => new RunFollower($each->text(), $names->nameOf($each) ?? $each->text()),
                $followers,
            ),
            $follower->text(),
            array_map(SequenceRunRow::fromRun(...), $page->runs),
            $page->total,
            $page->page->number,
            $page->lastPage(),
        );
    }

    private function noRuns(): SequenceRunList
    {
        return new SequenceRunList([], null, [], 0, 1, 1);
    }

    private function runNumbered(int $number): SequenceRun
    {
        try {
            return $this->runs->numbered($number);
        } catch (SequenceRunMissing $missing) {
            throw new NotFoundHttpException(previous: $missing);
        }
    }
}
