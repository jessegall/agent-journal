<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\DismissAgent;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Option;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\WorkProgressReader;
use Illuminate\Database\Eloquent\Collection;

/**
 * Dismisses a child agent while keeping its history.
 */
#[Handles(DismissAgentCommand::class)]
final readonly class DismissAgentHandler extends CommandHandler
{
    public function __construct(private WorkProgressReader $children) {}

    /**
     * Hides the child agent once its work is over.
     */
    public function handle(DismissAgentCommand $command, Agent $agent): Agent
    {
        $progress = $this->children->progressOf(new Collection([$agent]));

        $agent->dismiss(Option::fromArraysValue($progress, $command->agentId));

        return $agent;
    }
}
