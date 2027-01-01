<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Domains\ActorIds;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use Domain\Core\Agents\Contracts\Notices;
use Domain\Terminals\Dto\ComposeProject;
use Domain\Terminals\Events\TerminalNewsReported;
use Domain\Terminals\Models\TerminalChat;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Notifies an agent of the containers the journal stopped for it and of a project of Docker Compose it left running. The
 * notice waits for the next turn of the agent, so it starts none.
 */
final readonly class ContainerNotices
{
    /**
     * The minutes nothing may have used a project before its agent gets a notice of it.
     */
    private const int PROJECT_MINUTES = 30;

    public function __construct(
        private Dispatcher $events,
        private IdleAgentReader $idleAgents,
        private SweepLog $log,
        private ActorNameReader $names,
        private Repository $cache,
        private DriverRunStore $runs,
        private Notices $notices,
    ) {}

    /**
     * Notifies the agent of the run of the containers that were stopped while it rested.
     *
     * @param  string  $runId
     * @param  list<string>  $containers
     */
    public function notifyStopped(string $runId, array $containers): void
    {
        if ($containers === []) {
            return;
        }

        $actorIds = $this->runs->findMany(DriverRunFilters::all()->only($runId), new ActorIds());

        $text = __('terminals.containers.stopped', [
            'containers' => implode(' ', $containers),
            'minutes' => IdleAgentReader::REST_MINUTES,
        ]);

        foreach (TerminalChat::query()->forAgents($actorIds)->get() as $chat) {
            $this->hold($chat, $text);
        }
    }

    /**
     * Notifies an agent and the one that started it of each project that runs from its copy while it rests, once a day.
     *
     * @param  list<ComposeProject>  $projects
     */
    public function notifyUnused(array $projects): void
    {
        foreach ($projects as $project) {
            foreach (TerminalChat::query()->onBranches([$project->branch])->get() as $chat) {
                $isDue = $this->idleAgents->isIdle($chat, self::PROJECT_MINUTES)
                    && $this->cache->add("unused-project:{$project->branch}:{$project->name}", true, now()->addDay());

                if ($isDue) {
                    $this->notifyUnusedOf($chat, $project);
                }
            }
        }
    }

    /**
     * Holds the notices of one project and writes it in the system log.
     */
    private function notifyUnusedOf(TerminalChat $chat, ComposeProject $project): void
    {
        $words = [
            'project' => $project->name,
            'agent' => $this->names->nameOf($chat->agent_actor_id),
            'minutes' => self::PROJECT_MINUTES,
        ];

        $this->log->recordUnusedProject($project, $chat->agent_actor_id);

        $this->hold($chat, __('terminals.containers.project_unused', $words));

        foreach ($chat->parent_actor_id as $parentActorId) {
            foreach (TerminalChat::query()->forAgent($parentActorId)->get() as $parentChat) {
                $this->hold($parentChat, __('terminals.containers.started_agent_project_unused', $words));
            }
        }
    }

    /**
     * Holds the text for the agent of the chat until its next turn.
     */
    private function hold(TerminalChat $chat, string $text): void
    {
        $notice = $this->notices->text($chat->agent_actor_id, $chat->inbox_id, $text);

        $this->events->dispatch(TerminalNewsReported::ofNotice($notice));
    }
}
