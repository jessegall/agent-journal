<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\OpenChatInWaitingPage;

use App\Engine\Bus\Attributes\InternalCommand;
use Domain\Chat\Commands\ChatCommand;

/**
 * Takes the actor's page that waits for a chat from their terminal to that chat.
 *
 * @extends ChatCommand<bool>
 */
#[InternalCommand]
final readonly class OpenChatInWaitingPageCommand extends ChatCommand
{
    public function __construct(public string $actorId, public string $projectId, public string $inboxId) {}
}
