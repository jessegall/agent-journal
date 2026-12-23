<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\DismissSubagent;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Option;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\SubagentProgressReader;
use Illuminate\Database\Eloquent\Collection;

/**
 * Dismisses a subagent while keeping its history.
 */
#[Handles(DismissSubagentCommand::class)]
final readonly class DismissSubagentHandler extends CommandHandler
{
    public function __construct(private SubagentProgressReader $subagents) {}

    /**
     * Hides the subagent once its work is over.
     */
    public function handle(DismissSubagentCommand $command, Agent $agent): Agent
    {
        $progress = $this->subagents->progressOf(new Collection([$agent]));

        $agent->dismiss(Option::fromArraysValue($progress, $command->agentId));

        return $agent;
    }
}
