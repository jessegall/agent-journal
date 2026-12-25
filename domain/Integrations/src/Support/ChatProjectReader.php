<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Domains\ActorIds;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxMemberFilters;
use Domain\Integrations\Models\ChatProject;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Contracts\WorkingProjectReader;
use Domain\Projects\ProjectFilters;

/**
 * Finds the project of a chat: the one a user gave it, or else the one an agent there works in.
 */
final readonly class ChatProjectReader
{
    public function __construct(
        private InboxesApi $inboxes,
        private ProjectsApi $projects,
        private WorkingProjectReader $working,
    ) {}

    /**
     * The project with its repository; none for a chat without one.
     *
     * @param  string  $inboxId
     * @return Option<ProjectContract>
     */
    public function projectOf(string $inboxId): Option
    {
        $given = ChatProject::query()->forChat($inboxId)->latest('id')->option();

        return $given
            ->map(static fn (ChatProject $project): string => $project->project_id)
            ->orElse($this->idOfAgentIn($inboxId))
            ->flatMap($this->read(...));
    }

    /**
     * The project with the id; none once it is gone.
     *
     * @param  string  $projectId
     * @return Option<ProjectContract>
     */
    private function read(string $projectId): Option
    {
        $found = $this->projects->findMany(ProjectFilters::all()->withRepository()->only($projectId));

        return Option::fromValue($found->first());
    }

    /**
     * The project an agent of the chat works in, of the first that works in one.
     *
     * @param  string  $inboxId
     * @return Option<string>
     */
    private function idOfAgentIn(string $inboxId): Option
    {
        $memberIds = $this->inboxes->findMembers(InboxMemberFilters::inInbox($inboxId), new ActorIds());

        foreach ($memberIds as $memberId) {
            foreach ($this->working->projectOf($memberId) as $projectId) {
                return Option::fromValue($projectId);
            }
        }

        return new None();
    }
}
