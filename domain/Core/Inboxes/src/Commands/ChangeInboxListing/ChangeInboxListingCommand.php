<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\ChangeInboxListing;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Core\Inboxes\Commands\InboxCommand;
use Domain\Core\Inboxes\Data\InboxListingData;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Says whether the chat of an extension stands in the lists.
 *
 * @extends InboxCommand<null>
 */
#[InternalCommand]
final readonly class ChangeInboxListingCommand extends InboxCommand
{
    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
        public InboxListingData $data,
    ) {}
}
