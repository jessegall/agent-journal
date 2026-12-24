<?php

declare(strict_types=1);

namespace Domain\Terminals\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * A project of Docker Compose that runs from the copy of an agent, such as a second journal: its name and the branch of
 * that copy.
 */
final class ComposeProject extends JournalDto
{
    /**
     * How a terminal writes one: the branch, a colon and the name.
     */
    private const string PATTERN = '/^(journal\/[a-z0-9-]{1,90}):([a-z0-9][a-z0-9_-]{0,99})$/';

    private function __construct(
        public readonly string $branch,
        public readonly string $name,
    ) {}

    /**
     * The project in the text of a terminal; none for a text that holds something else.
     *
     * @param  string  $text
     * @return Option<self>
     */
    public static function fromText(string $text): Option
    {
        if (preg_match(self::PATTERN, $text, $found) !== 1) {
            return None::create();
        }

        return new Some(new self($found[1], $found[2]));
    }
}
