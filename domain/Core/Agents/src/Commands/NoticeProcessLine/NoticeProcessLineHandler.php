<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\NoticeProcessLine;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Shell\Data\QueuedAgentData;
use Domain\Core\Agents\Events\AgentsWaitedInLine;
use Domain\Core\Agents\Support\MainAgentReader;
use Domain\Core\Agents\Support\ProcessLinePrompt;
use Generator;

#[Handles(NoticeProcessLineCommand::class)]
final readonly class NoticeProcessLineHandler extends CommandHandler
{
    public function __construct(private MainAgentReader $mainAgents, private ProcessLinePrompt $prompts) {}

    /**
     * Raises the line of each chat of which two agents or more wait; two unrelated chats each hear of their own.
     *
     * @param  NoticeProcessLineCommand  $command
     * @return Generator<mixed, AgentsWaitedInLine>
     */
    public function handle(NoticeProcessLineCommand $command): Generator
    {
        foreach ($this->waitingByMainAgent($command->waiting) as $mainActorId => $waiting) {
            if (count($waiting) < 2) {
                continue;
            }

            $minutes = array_sum(array_column($waiting, 'minutesWaiting'));
            $warning = $this->prompts->promptOf($mainActorId, $minutes, $waiting, $command->running);

            foreach ($this->mainAgents->inboxFor($mainActorId, array_first($waiting)) as $inboxId) {
                yield new AgentsWaitedInLine($mainActorId, $inboxId, $minutes, $warning);
            }
        }
    }

    /**
     * The agents that wait, by the actor of the main agent above them.
     *
     * @param  list<QueuedAgentData>  $waiting
     * @return array<string, list<QueuedAgentData>>
     */
    private function waitingByMainAgent(array $waiting): array
    {
        $chats = [];

        foreach ($waiting as $agent) {
            foreach ($this->mainAgents->mainActorIdOf($agent->actorId) as $mainActorId) {
                $chats[$mainActorId][] = $agent;
            }
        }

        return $chats;
    }
}
