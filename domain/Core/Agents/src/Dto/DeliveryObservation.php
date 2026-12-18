<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;
use Domain\Core\Agents\Enums\TurnDeliveryStatus;
use Spatie\LaravelData\Attributes\Validation\Present;

/**
 * What a turn observed of its delivery: the batch of messages by its cause, and where the delivery stands now.
 */
final class DeliveryObservation extends JournalDto
{
    /**
     * @param  string  $causeKey  the batch, such as the inbox and the newest message it holds
     * @param  list<string>  $messageIds
     * @param  TurnDeliveryStatus  $status
     * @param  string  $reason  why a waiting delivery could not start, as its agent was told; empty for none
     */
    public function __construct(
        public readonly string $causeKey,
        public readonly array $messageIds,
        public readonly TurnDeliveryStatus $status,
        #[Present]
        public readonly string $reason = '',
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
