<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\PublishRunToChat;

use App\Bus\Attributes\AtomicChildren;
use App\Inboxes\Models\Inbox;
use App\Processes\Models\ProcessRun;
use Domain\Chat\Commands\CreateChatMessage\CreateChatMessageCommand;
use Domain\Chat\Commands\DockSource\DockSourceCommand;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Enums\ChatMessageType;
use Generator;

/**
 * Docks the run and records its chat mark in one transaction, so the chat never shows one without the other; a run
 * no agent started is left out.
 */
#[AtomicChildren('The docked run and its chat mark are shown together.')]
final readonly class PublishRunToChatHandler extends ChatCommandHandler
{
    /**
     * @return Generator<int, DockSourceCommand|CreateChatMessageCommand, mixed, null>
     */
    public function handle(PublishRunToChatCommand $command): Generator
    {
        $run = ProcessRun::findForAnyActor($command->runId);
        $agent = $run->author();

        if (! $agent->isAgent()) {
            return null;
        }

        $chat = Inbox::findPersonalOf($agent)->id;

        yield new DockSourceCommand($chat, ProcessRun::linkType(), $run->id);

        yield new CreateChatMessageCommand($chat, ProcessRun::linkType(), $run->id, ChatMessageType::Event);

        return null;
    }
}
