<?php

declare(strict_types=1);

namespace App\Notifications\Commands\HideNotificationReceipts;

use App\Actors\ActorReference;
use App\Bus\Attributes\HandledBy;
use App\Notifications\NotificationCommand;

/**
 * Hides up to the limit of the recipient's visible receipts that lead to these targets of one type, and answers how
 * many went. Only the commands that end a recipient's access to a target run it.
 *
 * @extends NotificationCommand<int>
 */
#[HandledBy(HideNotificationReceiptsHandler::class)]
final readonly class HideNotificationReceiptsCommand extends NotificationCommand
{
    /**
     * The most receipts of one target a recipient holds: one per occurrence, and a target has few.
     */
    public const int RECEIPTS_PER_TARGET_LIMIT = 50;

    /**
     * @param  list<string>  $targetIds
     */
    public function __construct(
        public array $targetIds,
        public ActorReference $recipient,
        public string $targetType,
        public int $limit,
    ) {}
}
