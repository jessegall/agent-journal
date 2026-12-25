<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\CreateMessage;

use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Carbon\CarbonInterface;
use Domain\Core\Inboxes\Commands\MessageCommand;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;
use Domain\Core\Inboxes\Resources\MessageResource;

/**
 * Writes a message in an inbox, as the actor the command names.
 *
 * @extends MessageCommand<MessageResource>
 */
final readonly class CreateMessageCommand extends MessageCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  string  $inboxId
     * @param  CreateMessageData  $data
     * @param  Option<string>  $repliesToMessageId  the message it answers; none for a message that answers none
     * @param  Option<CarbonInterface>  $writtenAt  when it was written, for a text that reaches the journal later; none for now
     * @param  Option<string>  $sendKey  the name the writer's browser gave it, the same each time it sends it; written once
     *                                   under that name, and changed only by a newer version; none for a message without one
     * @param  int  $sendRevision  which version of the message under its key this is
     * @param  Option<string>  $deliveryRequestId  the driver hook that requested delivery through the journal tool
     * @param  bool  $keepsPlace  whether it stood on the screen since it was written, so it stays above what came after it
     */
    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
        public CreateMessageData $data,
        #[Child(Message::class)]
        public Option $repliesToMessageId = new None(),
        public Option $writtenAt = new None(),
        public Option $sendKey = new None(),
        public int $sendRevision = 0,
        public Option $deliveryRequestId = new None(),
        public bool $keepsPlace = false,
    ) {}
}
