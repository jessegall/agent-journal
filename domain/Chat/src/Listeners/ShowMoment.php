<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Records\Contracts\MomentEvent;
use App\Engine\Sessions\Contracts\CurrentRun;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Core\Agents\InboxSubject;

/**
 * Shows a record in the chat its agent works in, at the moment it came up there.
 */
#[DisplayOnly]
final readonly class ShowMoment
{
    public function __construct(private CommandBus $commands, private CurrentRun $run) {}

    /**
     * Writes the record's place in the chat; nothing for what happened outside a chat.
     */
    public function handle(MomentEvent $event): void
    {
        foreach ($this->run->subject()->flatMap(InboxSubject::inboxIdOf(...)) as $inboxId) {
            foreach ($event->shownRecord() as $record) {
                $data = CreateChatMarkData::new(ChatMarkType::Record, $record->toText());

                $this->commands->dispatch(new CreateChatMarkCommand($inboxId, $data));
            }
        }
    }
}
