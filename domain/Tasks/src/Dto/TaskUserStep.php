<?php

declare(strict_types=1);

namespace Domain\Tasks\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * What a user does with a record a task waits for, such as answering a question.
 */
final class TaskUserStep extends JournalDto
{
    /**
     * @param  string  $action  the word on its button
     * @param  string  $about  such as the title of the question
     * @param  Option<string>  $postAddress  what the button posts to; none for one that opens what is waited for
     * @param  Option<string>  $command  a command to read before the button is pressed
     * @param  Option<string>  $footnote  a line below the command
     * @param  Option<list<string>>  $deciderActorIds  who alone may do it; none when whoever sees it may
     */
    public function __construct(
        public readonly string $action,
        public readonly string $about,
        public readonly Option $postAddress = new None(),
        public readonly Option $command = new None(),
        public readonly Option $footnote = new None(),
        public readonly Option $deciderActorIds = new None(),
    ) {}
}
