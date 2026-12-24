<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\OfferRecord;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Records\RecordReference;
use Domain\Chat\Commands\ChatCommand;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Offers a record to the dock of a chat, with its mark first when its card only shows beside one.
 *
 * @extends ChatCommand<null>
 */
#[Atomic]
#[InternalCommand]
final readonly class OfferRecordCommand extends ChatCommand
{
    public function __construct(
        #[Target(Inbox::class)]
        public string $inboxId,
        public RecordReference $record,
    ) {}
}
