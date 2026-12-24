<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Dto;

use App\Engine\Data\JournalDto;

/**
 * A message that stands in both journals from now on, and whether it was written here.
 */
final class NewLinkedMessage extends JournalDto
{
    private function __construct(
        public readonly string $messageId,
        public readonly string $sharedId,
        public readonly bool $isOurs,
    ) {}

    /**
     * One written here, known over there by its id here.
     */
    public static function ours(string $messageId): self
    {
        return new self($messageId, $messageId, true);
    }

    /**
     * One written over there.
     */
    public static function theirs(string $messageId, string $sharedId): self
    {
        return new self($messageId, $sharedId, false);
    }
}
