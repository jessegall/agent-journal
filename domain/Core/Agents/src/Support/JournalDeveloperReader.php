<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Domains\ActorIds;
use App\Engine\Projects\Contracts\WorkingFolderReader;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Enums\ArchiveFilter;
use Domain\Core\Inboxes\InboxFilters;
use Illuminate\Container\Attributes\Config;
use Illuminate\Database\Eloquent\Collection;

/**
 * Finds the agents that work on the code of the journal now, in a chat with a user, who can say what is to be done.
 */
final readonly class JournalDeveloperReader
{
    public function __construct(
        private DriverRunStore $runs,
        private InboxesApi $inboxes,
        private WorkingFolderReader $folders,
        #[Config('journal.release.repository')]
        private string $repository,
    ) {}

    /**
     * The agents in the middle of such work.
     *
     * @return Collection<int, Agent>
     */
    public function atWork(): Collection
    {
        $workingIds = $this->runs->findMany(DriverRunFilters::all()->inTurn(), new ActorIds());
        $developerIds = $this->talkingWithUsers($workingIds);

        if ($developerIds === []) {
            return new Collection();
        }

        return Agent::query()
            ->forActorIds($developerIds)
            ->get()
            ->filter($this->folders->worksOnRepository(?, $this->repository));
    }

    /**
     * Those of the actors that share an active chat with a user.
     *
     * @param  list<string>  $actorIds
     * @return list<string>
     */
    private function talkingWithUsers(array $actorIds): array
    {
        if ($actorIds === []) {
            return [];
        }

        $filters = InboxFilters::forAnyOf($actorIds)
            ->withUsers()
            ->matching(ArchiveFilter::Active)
            ->withMembers();

        $memberIds = $this->inboxes->findMany($filters)
            ->flatMap(static fn (InboxContract $inbox): array => $inbox->memberActorIds())
            ->all();

        return array_values(array_intersect($actorIds, $memberIds));
    }
}
