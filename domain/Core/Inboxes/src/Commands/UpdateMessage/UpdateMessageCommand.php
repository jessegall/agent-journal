<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\UpdateMessage;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Core\Inboxes\Commands\MessageCommand;
use Domain\Core\Inboxes\Data\UpdateMessageData;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;
use Domain\Core\Inboxes\Resources\MessageResource;

/**
 * Changes a message's body, by its writer.
 *
 * @extends MessageCommand<MessageResource>
 */
#[PageCommand]
#[Policy(Inbox::class, Authorize::Use)]
#[Policy(Message::class, Authorize::Update)]
final readonly class UpdateMessageCommand extends MessageCommand
{
    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
        #[Child(Message::class)]
        public string $messageId,
        public UpdateMessageData $data,
    ) {}
}
