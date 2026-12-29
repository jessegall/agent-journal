<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\DismissAgent;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Option;
use App\Engine\Presence\Commands\MarkActorOffline\MarkActorOfflineCommand;
use App\Engine\Shell\Commands\StopProcess\StopProcessCommand;
use App\Engine\Shell\Enums\StopReason;
use Domain\Core\Agents\Jobs\EndProgramsOfAgent;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Support\AgentWorkEnder;
use Domain\Core\Agents\Support\WorkProgressReader;
use Generator;
use Illuminate\Database\Eloquent\Collection;

/**
 * Dismisses a child agent while keeping its history.
 */
#[Handles(DismissAgentCommand::class)]
final readonly class DismissAgentHandler extends CommandHandler
{
    public function __construct(private WorkProgressReader $children, private AgentWorkEnder $ender) {}

    /**
     * Hides the child agent once its work is over, and ends its programs.
     *
     * @param  DismissAgentCommand  $command
     * @param  Agent  $agent
     * @return Generator<int, StopProcessCommand|EndProgramsOfAgent|MarkActorOfflineCommand, mixed, Agent>
     */
    public function handle(DismissAgentCommand $command, Agent $agent): Generator
    {
        $progress = $this->children->progressOf(new Collection([$agent]));

        $agent->dismiss(Option::fromArraysValue($progress, $command->agentId));

        foreach ($this->ender->messagesFor($agent->actor_id, StopReason::CleanedUp) as $ending) {
            yield $ending;
        }

        return $agent;
    }
}
