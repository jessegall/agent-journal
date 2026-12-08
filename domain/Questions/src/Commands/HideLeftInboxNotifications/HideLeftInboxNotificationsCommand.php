<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\HideLeftInboxNotifications;

use App\Actors\ActorReference;
use App\Actors\Contracts\ActorIdentity;
use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Attributes\HandledBy;
use App\Bus\Enums\CommandEntry;
use Domain\Questions\QuestionCommand;

/**
 * Hides, a batch at a time, the question notifications an actor holds for an inbox it left; returns how many it hid.
 *
 * @extends QuestionCommand<int>
 */
#[HandledBy(HideLeftInboxNotificationsHandler::class)]
#[CommandEntryAttribute(CommandEntry::Application, 'left inbox')]
final readonly class HideLeftInboxNotificationsCommand extends QuestionCommand
{
    public const int BATCH = 200;

    public ActorReference $recipient;

    public function __construct(
        ActorIdentity $recipient,
        public string $inboxId,
    ) {
        $this->recipient = ActorReference::of($recipient);
    }
}
