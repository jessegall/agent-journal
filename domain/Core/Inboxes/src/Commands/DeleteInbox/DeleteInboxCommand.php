<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\DeleteInbox;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Core\Inboxes\Commands\InboxCommand;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Removes an inbox with everything in it.
 *
 * @extends InboxCommand<null>
 */
#[PageCommand]
final readonly class DeleteInboxCommand extends InboxCommand
{
    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
    ) {}
}
