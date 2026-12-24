<?php

declare(strict_types=1);

namespace App\Engine\Shell\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * A command that was ended in a container because no command of an agent that runs used it.
 */
final class LeftCommand extends JournalDto
{
    /**
     * How the script that ended it writes one: the container, a bar, the minutes it ran, a colon and its name.
     */
    private const string PATTERN = '/^([a-zA-Z0-9][a-zA-Z0-9_.-]{0,127})\|(\d{1,7}):([A-Za-z0-9._\/ -]{1,120})$/';

    private function __construct(
        public readonly string $container,
        public readonly int $minutes,
        public readonly string $name,
    ) {}

    /**
     * The command in the text of the script; none for a text that holds something else.
     *
     * @param  string  $text
     * @return Option<self>
     */
    public static function fromText(string $text): Option
    {
        if (preg_match(self::PATTERN, $text, $found) !== 1) {
            return None::create();
        }

        return new Some(new self($found[1], (int) $found[2], $found[3]));
    }
}
