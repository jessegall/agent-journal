<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerRecordAnswers;

/**
 * Answers with the id of what it made, which the check refuses.
 */
final class StringAnswerHandler
{
    public function handle(): string
    {
        return 'id';
    }
}
