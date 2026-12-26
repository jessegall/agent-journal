<?php

declare(strict_types=1);

namespace Domain\Chat\Dto;

use App\Engine\Data\JournalDto;

/**
 * How many places a search found: each message of a chat and each other record is one.
 */
final class SearchCount extends JournalDto
{
    /**
     * @param  int  $total
     * @param  bool  $isOfMessages  whether all of them are messages of chats
     */
    public function __construct(
        public readonly int $total,
        public readonly bool $isOfMessages,
    ) {}

    /**
     * The count of records that each hold so many messages; 0 for a record that is found by itself.
     *
     * @param  list<int>  $messageCounts
     * @return self
     */
    public static function of(array $messageCounts): self
    {
        $places = array_map(self::placesOf(...), $messageCounts);

        return new self(array_sum($places), $messageCounts !== [] && ! in_array(0, $messageCounts, true));
    }

    /**
     * How many places a record with so many messages counts for.
     */
    private static function placesOf(int $messageCount): int
    {
        return max(1, $messageCount);
    }
}
