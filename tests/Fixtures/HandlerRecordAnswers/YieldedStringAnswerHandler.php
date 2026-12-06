<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerRecordAnswers;

use Generator;

/**
 * Answers with an id after yielding, which the check refuses.
 */
final class YieldedStringAnswerHandler
{
    /**
     * @return Generator<int, object, mixed, string>
     */
    public function handle(): Generator
    {
        yield from [];

        return 'id';
    }
}
