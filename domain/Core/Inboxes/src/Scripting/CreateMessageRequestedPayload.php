<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Scripting;

use App\Engine\Data\JournalDto;
use App\Engine\Scripting\Attributes\Help;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * What a script reads as hook when a user is about to send a message.
 */
final class CreateMessageRequestedPayload extends JournalDto
{
    public function __construct(
        #[Ulid]
        #[Help('inboxes.scripting.create_message_requested_payload.inbox_id')]
        public readonly string $inboxId,
        #[Help('inboxes.scripting.create_message_requested_payload.body')]
        public readonly string $body,
    ) {}

    /**
     * The values of the message the command would write.
     */
    public static function fromCommand(CreateMessageCommand $command): self
    {
        return new self($command->inboxId, $command->data->body);
    }
}
