<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\CreateChatPin;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Chat\Commands\ChatCommand;
use Domain\Chat\Data\CreateChatPinData;
use Domain\Chat\Resources\ChatPinResource;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Pins a web address, a record or a message at the top of a chat, or puts what is pinned there already first again with
 * the new words.
 *
 * @extends ChatCommand<ChatPinResource>
 */
#[Policy(Inbox::class, Authorize::Use)]
#[PageCommand(outcome: PageOutcome::NewRecord)]
final readonly class CreateChatPinCommand extends ChatCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
        public CreateChatPinData $data,
    ) {}
}
