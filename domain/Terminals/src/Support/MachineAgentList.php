<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Terminals\Data\MachineAgentRowData;
use Domain\Terminals\Models\MachineAgent;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Resources\MachineResource;

/**
 * Lists names and states the worker can display without receiving other information about the agents.
 */
final readonly class MachineAgentList
{
    public function __construct(private AgentsApi $agents, private ProjectsApi $projects) {}

    /**
     * The recent agents of this machine.
     *
     * @param  MachineResource  $machine
     * @return list<MachineAgentRowData>
     */
    public function forMachine(MachineResource $machine): array
    {
        $work = MachineAgent::query()->onMachine($machine->id)->latest('id')->limit(20)->get()->keyBy('terminal_chat_id');

        if ($work->isEmpty()) {
            return [];
        }

        $chats = TerminalChat::query()->whereKey($work->keys()->all())->get()->toBase();
        $actorIds = $chats->map(static fn (TerminalChat $chat): string => $chat->agent_actor_id)->values()->all();
        $filters = AgentFilters::forActors($actorIds);
        $agents = $this->agents->findMany($filters)->keyBy(static fn (AgentContract $agent): string => $agent->actorId);
        $projectIds = $work->map(static fn (MachineAgent $run): string => $run->project_id)->unique()->values()->all();

        $projects = $this->projects->findManyById($projectIds)
            ->keyBy(static fn (ProjectContract $project): string => $project->id);

        $rows = [];

        foreach ($chats as $chat) {
            $agent = $agents->get($chat->agent_actor_id);
            $run = $work->get($chat->id);

            if ($agent instanceof AgentContract && $run instanceof MachineAgent) {
                $project = $projects->get($run->project_id);

                if (! $project instanceof ProjectContract) {
                    continue;
                }

                $rows[] = MachineAgentRowData::from([
                    'runId' => $run->run_id,
                    'name' => $agent->name,
                    'status' => $run->state->label(),
                    'project' => $project->name,
                    'driver' => $run->startData()->driverLabel,
                ]);
            }
        }

        return $rows;
    }
}
