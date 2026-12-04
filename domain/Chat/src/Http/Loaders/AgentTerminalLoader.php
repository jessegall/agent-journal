<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Loaders;

use App\Processes\Models\ProcessRun;
use App\Sessions\Contracts\AgentDirectory;
use Domain\Chat\Data\AgentInput;
use Domain\Chat\Data\AgentTerminalData;
use Domain\Chat\Data\TerminalCommandData;

/**
 * The commands an agent ran, oldest first, read when its terminal opens beside the chat; an agent the viewer cannot
 * see has no terminal to read.
 */
final readonly class AgentTerminalLoader
{
    /**
     * The most commands the terminal lists.
     */
    private const int MOST_COMMANDS = 50;

    public function __construct(private AgentDirectory $agents) {}

    public function __invoke(AgentInput $input): AgentTerminalData
    {
        $agent = $this->agents->visibleAgent($input->agentId);
        $runs = ProcessRun::findNewestOfActor($input->agentId, self::MOST_COMMANDS);
        $commands = array_values(array_map($this->commandOf(...), array_reverse($runs->all())));

        return new AgentTerminalData($agent->name, $commands);
    }

    private function commandOf(ProcessRun $run): TerminalCommandData
    {
        $parts = $run->parts->sortBy(['syntax_node', 'attempt']);
        $last = $parts->last();
        $isEnded = $run->areLoadedPartsFinal();
        $exitCode = $isEnded ? $last?->end_code : null;
        $startedAt = $parts->first()?->started_at?->toIso8601String();

        return new TerminalCommandData($run->id, $run->command_line, ! $isEnded, $exitCode, $startedAt);
    }
}
