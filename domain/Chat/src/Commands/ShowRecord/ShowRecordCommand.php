<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\ShowRecord;

use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Contracts\InternalCommand;
use Domain\Chat\Commands\ChatCommand;
use Domain\Chat\Docking\Contracts\Dockable;
use Domain\Chat\Resources\ChatMarkResource;

/**
 * Shows a new record in a chat: its mark, and then its card in the chat's dock.
 *
 * @extends ChatCommand<ChatMarkResource>
 */
final readonly class ShowRecordCommand extends ChatCommand implements AuthenticatedCommand, InternalCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        public string $inboxId,
        public Dockable $dockable,
    ) {}
}
