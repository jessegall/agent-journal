<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use Domain\Core\Agents\Messages\OutsideText;

/**
 * Writes the line that says words from outside are no decision of the agent's user.
 */
final readonly class OutsideWordsLineWriter
{
    /**
     * The most messages the line names by their number.
     */
    private const int NAMED_LIMIT = 10;

    /**
     * The line for the messages of these writers in the inbox, the newest of them named by their numbers.
     *
     * @param  string  $inboxId
     * @param  list<string>  $writerNames
     * @param  list<int>  $numbers
     * @return string
     */
    public function lineOf(string $inboxId, array $writerNames, array $numbers): string
    {
        $names = array_map(OutsideText::nameOf(...), $writerNames);

        return trans_choice('journal-links.prompts.outside_words', count($numbers), [
            'names' => implode(', ', $names),
            'numbers' => implode(', ', array_slice($numbers, -self::NAMED_LIMIT)),
            'inbox' => $inboxId,
        ]);
    }
}
