<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Dto;

use App\Engine\Data\JournalDto;
use Carbon\CarbonInterface;

/**
 * What a guest reads of one message, the message it answers, itself when it answers none, and what its writer saw.
 */
final class NewGuestLine extends JournalDto
{
    /**
     * @param  string  $inboxId
     * @param  string  $messageId
     * @param  int  $number
     * @param  string  $originalMessageId
     * @param  int  $originalNumber
     * @param  string  $name
     * @param  string  $body
     * @param  CarbonInterface  $sentAt
     * @param  list<string>  $seenIds  the guest links the writer of the original saw
     * @param  int  $sentMicros  when it was written, in microseconds, which orders what a guest reads
     */
    public function __construct(
        public readonly string $inboxId,
        public readonly string $messageId,
        public readonly int $number,
        public readonly string $originalMessageId,
        public readonly int $originalNumber,
        public readonly string $name,
        public readonly string $body,
        public readonly CarbonInterface $sentAt,
        public readonly array $seenIds,
        public readonly int $sentMicros,
    ) {}
}
