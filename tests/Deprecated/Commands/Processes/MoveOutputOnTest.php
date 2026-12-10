<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Processes;

use App\Deprecated\Processes\Commands\MoveOutputOn\MoveOutputOnCommand;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A run's command moves on under its numbered output, made the first time and kept after.
 */
#[TestsCommand(MoveOutputOnCommand::class)]
final class MoveOutputOnTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_output_is_numbered_once_and_moved_on(): void
    {
        $run = $this->journal->owner()->agent('Runner')->actAs('Runner')->createProcessRun('Read', 'cat composer.json');

        $first = $this->journal->asSystem(new MoveOutputOnCommand($run->id, 0))->get();
        $again = $this->journal->asSystem(new MoveOutputOnCommand($run->id, 5))->get();

        $this->assertSame($first, $again);
        $this->assertTrue($run->refresh()->processOutputs->sole()->hasMovedOn());
    }
}
