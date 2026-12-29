<?php

declare(strict_types=1);

namespace Domain\Tasks\Dto;

use App\Engine\Data\JournalDto;

/**
 * What a user does with a record a task waits for, such as answering a question.
 */
final class TaskUserStep extends JournalDto
{
    /**
     * @param  string  $action  the word on its button
     * @param  string  $about  such as the title of the question
     */
    public function __construct(
        public readonly string $action,
        public readonly string $about,
    ) {}
}
