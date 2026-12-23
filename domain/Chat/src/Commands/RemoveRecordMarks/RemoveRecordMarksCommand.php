<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\RemoveRecordMarks;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Chat\Commands\ChatCommand;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Removes the marks of records that have left this chat.
 *
 * @extends ChatCommand<void>
 */
#[InternalCommand]
final readonly class RemoveRecordMarksCommand extends ChatCommand
{
    /**
     * @param  string  $inboxId
     * @param  list<string>  $records  record references as text
     */
    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
        public array $records,
    ) {}
}
