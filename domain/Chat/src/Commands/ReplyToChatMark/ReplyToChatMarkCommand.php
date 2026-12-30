<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\ReplyToChatMark;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Records\RecordReference;
use Domain\Chat\Commands\ChatCommand;
use Domain\Chat\Data\ReplyToChatMarkData;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Writes one reply in a chat to the records it shows, as the acting actor; nothing when the chat has a mark of none.
 *
 * @extends ChatCommand<null>
 */
#[Atomic]
#[InternalCommand]
final readonly class ReplyToChatMarkCommand extends ChatCommand
{
    /**
     * @param  string  $inboxId
     * @param  list<RecordReference>  $records
     * @param  ReplyToChatMarkData  $data
     */
    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
        public array $records,
        public ReplyToChatMarkData $data,
    ) {}
}
