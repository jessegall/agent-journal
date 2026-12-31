<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\ReplyToChatMark;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Records\RecordReference;
use Domain\Chat\Commands\ChatCommand;
use Domain\Core\Agents\Dto\RecordNotice;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Writes one reply in a chat to the records it shows, as the acting actor, and gives back the records it shows nowhere.
 *
 * @extends ChatCommand<list<RecordReference>>
 */
#[Atomic]
#[InternalCommand]
final readonly class ReplyToChatMarkCommand extends ChatCommand
{
    /**
     * @param  string  $inboxId
     * @param  list<RecordNotice>  $notices  what is written about each record
     */
    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
        public array $notices,
    ) {}
}
