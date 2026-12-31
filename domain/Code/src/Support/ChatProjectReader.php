<?php

declare(strict_types=1);

namespace Domain\Code\Support;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatAgents;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Projects\Contracts\WorkingProjectReader;

/**
 * Finds the project a chat is about: the one its newest agent works in.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class ChatProjectReader
{
    public function __construct(
        private ChatAgents $agents,
        private WorkingProjectReader $projects,
    ) {}

    /**
     * The id of the project; none while no agent of the chat works in one.
     *
     * @param  string  $inboxId
     * @return Option<string>
     */
    public function projectOf(string $inboxId): Option
    {
        return $this->workerIn($inboxId)->map(static fn (ChatWorker $worker): string => $worker->projectId);
    }

    /**
     * The newest agent of the chat that works in a project, with that project; none while none does.
     *
     * @param  string  $inboxId
     * @return Option<ChatWorker>
     */
    public function workerIn(string $inboxId): Option
    {
        $agents = $this->agents->membersIn($inboxId);
        $actorIds = $agents->map(static fn (AgentContract $agent): string => $agent->actorId)->values()->all();
        $projectIds = $this->projects->projectsOf($actorIds);

        foreach ($agents as $agent) {
            if (isset($projectIds[$agent->actorId])) {
                return new Some(new ChatWorker($agent, $projectIds[$agent->actorId]));
            }
        }

        return new None();
    }
}
