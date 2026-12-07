<?php

declare(strict_types=1);

namespace App\Messages\Commands\NotifyParentOfStop;

use App\Actors\ActorReference;
use App\Actors\Contracts\AgentTextRenderer as AgentTextRendererContract;
use App\Agents\Dtos\AgentText;
use App\Bus\Attributes\RunContext;
use App\Bus\Child;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Enums\CommandEntry;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use App\Resolvers\Actors\DefaultInboxHolderResolver;
use App\Support\Data\RecordIdentity;
use Generator;

#[RunContext(CommandEntry::DriverWorker, 'child stopped')]
final readonly class NotifyParentOfStopHandler implements CommandHandler
{
    public function __construct(private AgentTextRendererContract $texts) {}

    /**
     * @return Generator<int, SendMessageCommand, mixed, RecordIdentity>
     */
    public function handle(NotifyParentOfStopCommand $command): Generator
    {
        $parent = ActorReference::forAgent($command->parentAgentId);
        $inboxId = DefaultInboxHolderResolver::forActor($parent)->resolve()->defaultInboxId();
        $values = [
            'agent' => $command->childAgentId,
            'session' => $command->sessionId,
        ];
        $notice = $this->texts->render(AgentText::of('core.subagents.stopped', $values));

        return yield from Child::result(new SendMessageCommand($inboxId, $notice));
    }
}
