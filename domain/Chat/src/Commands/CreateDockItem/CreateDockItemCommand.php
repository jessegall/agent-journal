<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\CreateDockItem;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Chat\Commands\ChatCommand;
use Domain\Chat\Data\CreateDockItemData;
use Domain\Chat\Resources\DockItemResource;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Docks a record in a chat, or shows its closed card there again.
 *
 * @extends ChatCommand<DockItemResource>
 */
#[Policy(Inbox::class, Authorize::Use)]
#[PageCommand(outcome: PageOutcome::NewRecord)]
final readonly class CreateDockItemCommand extends ChatCommand
{
    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
        public CreateDockItemData $data,
    ) {}
}
