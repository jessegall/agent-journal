<?php

declare(strict_types=1);

namespace App\Messages\Commands\NotifyParentOfStop;

use App\Actors\ActorReference;
use App\Actors\Contracts\AgentTextRenderer as AgentTextRendererContract;
use App\Actors\DefaultInboxes;
use App\Agents\Data\AgentText;
use App\Bus\Contracts\CommandHandler;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use Generator;

final readonly class NotifyParentOfStopHandler implements CommandHandler
{
    public function __construct(private AgentTextRendererContract $texts, private DefaultInboxes $inboxes) {}

    /**
     * @return Generator<int, SendMessageCommand, string, string>
     */
    public function handle(NotifyParentOfStopCommand $command): Generator
    {
        $inboxId = $this->inboxes->idOf(ActorReference::forAgent($command->parentAgentId));

        $values = [
            'agent' => $command->childAgentId,
            'session' => $command->sessionId,
        ];

        $notice = $this->texts->render(AgentText::of('core.subagents.stopped', $values));

        return yield new SendMessageCommand($inboxId, $notice);
    }
}
