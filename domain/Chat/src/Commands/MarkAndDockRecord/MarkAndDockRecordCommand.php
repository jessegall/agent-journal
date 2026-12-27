<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\MarkAndDockRecord;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Chat\Commands\ChatCommand;
use Domain\Chat\Docking\Contracts\Dockable;
use Domain\Chat\Resources\ChatMarkResource;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Shows a new record in a chat: its mark, and then its card in the chat's dock.
 *
 * @extends ChatCommand<ChatMarkResource>
 */
#[InternalCommand]
final readonly class MarkAndDockRecordCommand extends ChatCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
        public Dockable $dockable,
    ) {}
}
