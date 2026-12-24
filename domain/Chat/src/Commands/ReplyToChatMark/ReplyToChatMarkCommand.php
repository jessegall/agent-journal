<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\ReplyToChatMark;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use Domain\Chat\Commands\ChatCommand;
use Domain\Chat\Data\ReplyToChatMarkData;
use Domain\Chat\Resources\ChatMarkResource;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Writes a reply once in a chat that shows a record, as the acting actor; nothing when the chat has no mark of it.
 *
 * @extends ChatCommand<Option<ChatMarkResource>>
 */
#[Atomic]
#[InternalCommand]
final readonly class ReplyToChatMarkCommand extends ChatCommand
{
    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
        public RecordReference $record,
        public ReplyToChatMarkData $data,
    ) {}
}
