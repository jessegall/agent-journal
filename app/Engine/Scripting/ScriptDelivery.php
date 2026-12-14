<?php

declare(strict_types=1);

namespace App\Engine\Scripting;

use App\Engine\Data\JournalDto;

/**
 * Whether the actor reads a script's text in the reply of the hook it runs on, or later, with the key of what it ran on.
 */
final class ScriptDelivery extends JournalDto
{
    private function __construct(
        public readonly bool $isReadInReply,
        public readonly string $occurrenceKey,
    ) {}

    /**
     * Text the actor reads in the reply of the hook the script runs on.
     */
    public static function inReply(): self
    {
        return new self(true, '');
    }

    /**
     * Text nothing reads now, such as on an event or when a session ends, which waits for the actor's next turn; the key
     * names what the script ran on, so the same text of one occurrence waits once.
     */
    public static function later(string $occurrenceKey): self
    {
        return new self(false, $occurrenceKey);
    }
}
