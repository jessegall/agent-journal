<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\CreateDockItem;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Chat\Commands\ChatCommand;
use Domain\Chat\Data\CreateDockItemData;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Docks a record in a chat, or shows its closed card there again.
 */
final readonly class CreateDockItemCommand extends ChatCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
        public CreateDockItemData $data,
    ) {}
}
