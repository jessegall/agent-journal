<?php

declare(strict_types=1);

namespace App\Agents\Commands\RecordAgentStopped;

use App\Agents\Models\Agent;
use App\Agents\Models\AgentStop;
use App\Bus\Contracts\CommandHandler;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use Generator;

final readonly class RecordAgentStoppedHandler implements CommandHandler
{
    /**
     * @return Generator<int, SendMessageCommand>
     */
    public function handle(RecordAgentStoppedCommand $command): Generator
    {
        $agent = Agent::query()->findOrFail($command->stack->agentId);
        $isFirstRecord = AgentStop::create($command->turnId, $agent, $command->stack->sessionId);
        $inbox = $agent->findInboxSharedWithParent();

        if ($isFirstRecord && $inbox !== null && $command->closingWords !== '') {
            yield new SendMessageCommand($inbox->id, $command->closingWords);
        }
    }
}
