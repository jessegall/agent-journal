<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;
use Domain\Core\Agents\Enums\TurnDeliveryStatus;

/**
 * What a turn observed of its delivery: the batch of messages by its cause, and where the delivery stands now.
 */
final class DeliveryObservation extends JournalDto
{
    /**
     * @param  string  $causeKey  the batch, such as the inbox and the newest message it holds
     * @param  list<string>  $messageIds
     * @param  TurnDeliveryStatus  $status
     */
    public function __construct(
        public readonly string $causeKey,
        public readonly array $messageIds,
        public readonly TurnDeliveryStatus $status,
    ) {}
}
