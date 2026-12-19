<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\ArchiveInbox;

use App\Engine\Bus\Attributes\Target;
use Domain\Core\Inboxes\Commands\InboxCommand;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Resources\InboxResource;

/**
 * Puts the inbox in the archive, out of the list of active ones.
 *
 * @extends InboxCommand<InboxResource>
 */
final readonly class ArchiveInboxCommand extends InboxCommand
{
    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
    ) {}
}
