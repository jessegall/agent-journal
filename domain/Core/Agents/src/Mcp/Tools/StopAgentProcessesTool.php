<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Mcp\Tools;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Command;
use App\Engine\Shell\Contracts\ProcessReader;
use App\Engine\Shell\Dto\ProcessObservation;
use App\Mcp\Attributes\UseWords;
use App\Mcp\CommandTool;
use Domain\Core\Agents\Commands\StopAgentProcesses\StopAgentProcessesCommand;
use Domain\Core\Agents\Models\Agent;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('processes_stop_all')]
#[UseWords('agents.mcp.tools.stop_agent_processes.done')]
#[Description('agents.mcp.tools.stop_agent_processes.description')]
final class StopAgentProcessesTool extends CommandTool
{
    protected string $command = StopAgentProcessesCommand::class;

    public function __construct(private readonly CurrentActor $actor, private readonly ProcessReader $processes) {}

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'agent' => $schema->string()->description(__('agents.mcp.tools.stop_agent_processes.agent.description')),
        ];
    }

    /**
     * The stop for the agent named, or for the agent that uses the tool when it names none.
     */
    #[Override]
    protected function commandFor(Request $request): Command
    {
        if ($request->filled('agent')) {
            return parent::commandFor($request);
        }

        $agent = Agent::query()->forActorId($this->actor->actor()->actorId())->firstOrFail();

        return new StopAgentProcessesCommand($agent->id);
    }

    /**
     * How far each of the processes is now, on a line of its own.
     *
     * @param  list<string>  $result
     * @return string
     */
    #[Override]
    protected function outputOf(mixed $result): string
    {
        if ($result === []) {
            return __('agents.mcp.tools.stop_agent_processes.none');
        }

        $lines = array_map(self::lineOf(...), $this->processes->endsOf($result));

        return implode("\n", $lines);
    }

    /**
     * The number and name of the process, and how far it is.
     */
    private static function lineOf(ProcessObservation $observation): string
    {
        $process = $observation->process;

        return __('agents.mcp.tools.stop_agent_processes.line', [
            'process' => $process->number->getOrElse($process->id),
            'name' => $process->name->getOrElse($process->command),
            'status' => $observation->statusLabel(now()),
        ]);
    }
}
