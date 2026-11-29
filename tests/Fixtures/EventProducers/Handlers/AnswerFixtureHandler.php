<?php

declare(strict_types=1);

namespace Tests\Fixtures\EventProducers\Handlers;

use App\Bus\Answers\AfterCommit;
use Generator;
use Tests\Fixtures\EventProducers\Events\FixtureChanged;

/**
 * A handler that yields a fact with no row as an AfterCommit part from a file its list does not name.
 */
final readonly class AnswerFixtureHandler
{
    /**
     * @return Generator<int, AfterCommit, null, null>
     */
    public function handle(string $taskId): Generator
    {
        yield new AfterCommit(new FixtureChanged($taskId));

        return null;
    }
}
