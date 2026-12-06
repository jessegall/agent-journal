<?php

declare(strict_types=1);

namespace Tests\Fixtures\Architecture\NamedTwice;

use Domain\Tasks\Tests\Fixtures\TaskFixtureBuilder;

/**
 * A chain that names a task twice, and three that pass: a step between, another name read back, and a reader on its
 * own line.
 */
final class NamedTwiceChain
{
    public function twice(TaskFixtureBuilder $tasks): object
    {
        return $tasks->task('Ship')->taskCalled('Ship');
    }

    public function withStepBetween(TaskFixtureBuilder $tasks): object
    {
        return $tasks->task('Ship')->startRun('Ship', 'Ada')->taskCalled('Ship');
    }

    public function anotherName(TaskFixtureBuilder $tasks): object
    {
        return $tasks->task('Ship')->taskCalled('Dock');
    }

    public function readerAlone(TaskFixtureBuilder $tasks): object
    {
        $tasks->task('Ship');

        return $tasks->taskCalled('Ship');
    }
}
