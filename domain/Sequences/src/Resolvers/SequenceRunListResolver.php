<?php

declare(strict_types=1);

namespace Domain\Sequences\Resolvers;

use App\Actors\ActorReference;
use App\Actors\Contracts\ActorLabels;
use App\Actors\Contracts\ActorVisibility;
use App\Actors\Exceptions\CrossOwnerReadRefused;
use App\Actors\Exceptions\InvalidActorText;
use App\Http\Pages\Resolver;
use Domain\Sequences\Http\Requests\SequenceRunsRequest;
use Domain\Sequences\Http\View\RunFollower;
use Domain\Sequences\Http\View\SequenceRunList;
use Domain\Sequences\Http\View\SequenceRunRow;
use Domain\Sequences\Repositories\Support\SequenceRunReader;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * A page of the chosen actor's runs, the first actor's when none was chosen, for a caller who may read every owner's
 * runs; none for a caller who reads only the run asked for, or for a run nobody follows.
 *
 * @extends Resolver<SequenceRunList|null>
 */
final class SequenceRunListResolver extends Resolver
{
    public function __construct(
        private readonly SequenceRunReader $runs,
        private readonly ActorVisibility $visibility,
        private readonly ActorLabels $labels,
        private readonly SequenceRunsRequest $request,
        private readonly AskedSequenceRunResolver $asked,
    ) {}

    public function resolve(): SequenceRunList|null
    {
        $run = $this->asked->resolve();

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
                return new SequenceRunList([], null, [], 0, 1, 1);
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

        $runFollowers = array_map(
            fn (ActorReference $each) => new RunFollower($each->text(), $names->nameOf($each) ?? $each->text()),
            $followers,
        );

        return SequenceRunList::from([
            'followers' => $runFollowers,
            'follower' => $follower->text(),
            'runs' => $page->runs,
            'total' => $page->total,
            'page' => $page->page->number,
            'lastPage' => $page->lastPage(),
        ]);
    }
}
