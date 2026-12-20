<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\RenameInbox;

use App\Engine\Bus\Attributes\Target;
use Domain\Core\Inboxes\Commands\InboxCommand;
use Domain\Core\Inboxes\Data\RenameInboxData;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Resources\InboxResource;

/**
 * Gives an inbox another name.
 *
 * @extends InboxCommand<InboxResource>
 */
final readonly class RenameInboxCommand extends InboxCommand
{
    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
        public RenameInboxData $data,
    ) {}
}
