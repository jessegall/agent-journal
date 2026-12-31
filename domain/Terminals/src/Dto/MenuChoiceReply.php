<?php

declare(strict_types=1);

namespace Domain\Terminals\Dto;

use App\Engine\Drivers\DisposableAgents\Reply;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;

/**
 * The line of a menu a disposable agent takes, by its number from 1, or 0 for a person.
 */
final class MenuChoiceReply extends Reply
{
    /**
     * The number that leaves the menu to a person.
     */
    private const int PERSON = 0;

    public function __construct(
        #[Min(self::PERSON), Max(TerminalScreen::LINES_LIMIT)]
        public readonly int $line,
    ) {}

    /**
     * The number of the line; none when the menu is left to a person.
     *
     * @return Option<int>
     */
    public function chosenLine(): Option
    {
        return Option::when($this->line !== self::PERSON, $this->line);
    }
}
