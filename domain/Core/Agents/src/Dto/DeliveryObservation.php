<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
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
     * @param  Option<string>  $reason  why a waiting delivery could not start, as its agent was told; none for none
     */
    public function __construct(
        public readonly string $causeKey,
        public readonly array $messageIds,
        public readonly TurnDeliveryStatus $status,
        public readonly Option $reason = new None(),
    ) {}

    /**
     * The ids of the messages that were not taken.
     *
     * @param  list<string>  $messageIds
     * @return list<string>
     */
    public function idsLeftOf(array $messageIds): array
    {
        return array_values(array_diff($messageIds, $this->messageIds));
    }
}
