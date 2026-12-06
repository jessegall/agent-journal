<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\HideLeftInboxNotifications;

use App\Actors\ActorReference;
use App\Actors\Contracts\ActorIdentity;
use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Command;
use App\Bus\Enums\CommandEntry;

/**
 * Hides, a batch at a time, the question notifications an actor holds for an inbox it left; returns how many it hid.
 *
 * @extends Command<int>
 */
#[CommandEntryAttribute(CommandEntry::EngineCleanup)]
final readonly class HideLeftInboxNotificationsCommand extends Command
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
