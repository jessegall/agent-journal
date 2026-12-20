<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * Whether the actor reads a script's text in the reply of the hook it runs on, or later, with the key of what it ran on
 * and the name of the script that sends it.
 */
final class ScriptDeliveryData extends JournalData
{
    /**
     * @param  bool  $isReadInReply
     * @param  Option<string>  $occurrenceKey  what the script ran on; none for text read in the reply
     * @param  Option<string>  $scriptName  the script that sends the text; none until it is named
     */
    private function __construct(
        public readonly bool $isReadInReply,
        public readonly Option $occurrenceKey = new None(),
        public readonly Option $scriptName = new None(),
    ) {}

    /**
     * Text the actor reads in the reply of the hook the script runs on.
     */
    public static function inReply(): self
    {
        return new self(true);
    }

    /**
     * Text nothing reads now, such as on an event or when a session ends, which waits for the actor's next turn; the key
     * names what the script ran on, so the same text of one occurrence waits once.
     */
    public static function forOccurrence(string $occurrenceKey): self
    {
        return new self(false, new Some($occurrenceKey));
    }

    /**
     * The delivery for one occurrence of the name; two that carry the same values are the same delivery.
     */
    public static function ofOccurrence(string $name, object $occurrence): self
    {
        return self::forOccurrence($name.':'.hash('sha256', serialize($occurrence)));
    }

    /**
     * The same delivery for the text of the named script.
     */
    public function forScript(string $scriptName): self
    {
        return clone ($this, ['scriptName' => new Some($scriptName)]);
    }
}
