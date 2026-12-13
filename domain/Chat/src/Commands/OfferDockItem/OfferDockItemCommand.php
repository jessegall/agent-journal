<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\OfferDockItem;

use App\Engine\Bus\Attributes\Target;
use Domain\Chat\Commands\ChatCommand;
use Domain\Chat\Data\OfferDockItemData;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Docks a record in the chat an agent works in when it fits quietly, and never refuses.
 */
final readonly class OfferDockItemCommand extends ChatCommand
{
    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
        public OfferDockItemData $data,
    ) {}
}
