<?php

declare(strict_types=1);

namespace Domain\TestExtension\Commands\ChangeNotesChatListing;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Command;
use Domain\Core\Inboxes\Enums\InboxListing;

/**
 * Takes a chat about the notes out of the lists, or puts it back.
 *
 * @extends Command<null>
 */
#[Atomic]
final readonly class ChangeNotesChatListingCommand extends Command
{
    public function __construct(
        public string $inboxId,
        public InboxListing $listing,
    ) {}
}
