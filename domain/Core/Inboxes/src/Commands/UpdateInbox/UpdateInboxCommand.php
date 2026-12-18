<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\UpdateInbox;

use App\Engine\Bus\Attributes\Target;
use Domain\Core\Inboxes\Commands\InboxCommand;
use Domain\Core\Inboxes\Data\UpdateInboxData;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Resources\InboxResource;

/**
 * Changes an inbox's label.
 *
 * @extends InboxCommand<InboxResource>
 */
final readonly class UpdateInboxCommand extends InboxCommand
{
    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
        public UpdateInboxData $data,
    ) {}
}
