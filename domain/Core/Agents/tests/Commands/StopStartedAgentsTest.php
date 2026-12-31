<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use App\Drivers\Claude\PrintDriver;
use App\Drivers\Codex\ExecDriver;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Enums\StoppedWork;
use Domain\Core\Agents\Commands\StopStartedAgents\StopStartedAgentsCommand;
use Domain\Core\Agents\Tests\Support\StopsFamilies;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StopStartedAgentsCommand::class)]
final class StopStartedAgentsTest extends EngineTestCase
{
    use StopsFamilies;

    /**
     * @param  class-string  $driver
     */
    #[DataProvider('drivers')]
    public function test_a_stop_takes_every_level_at_work_along_and_leaves_what_had_ended(string $driver): void
    {
        $this->actor();

        [$parent, $child] = $this->assignedFamily();
        $grandchild = $this->childOf($child);
        $done = $this->childOf($parent);

        $this->turnOf($parent, $driver);
        $childRun = $this->turnOf($child, $driver);
        $grandRun = $this->turnOf($grandchild, $driver);
        $doneRun = $this->turnOf($done, $driver);

        $this->dispatch(new EndDriverRunCommand($doneRun->id));
        $this->stopTurnOf($parent);

        $this->assertSame([true, StoppedWork::Paused], [
            $childRun->refresh()->is_stop_requested,
            $childRun->stopped_work,
        ]);
        $this->assertTrue($grandRun->refresh()->is_stop_requested);
        $this->assertFalse($doneRun->refresh()->is_stop_requested);
        $this->assertSame(
            [$parent->actorId(), $child->actorId(), ''],
            [$this->stoppedWith($child), $this->stoppedWith($grandchild), $this->stoppedWith($done)],
        );
    }

    /**
     * @return array<string, array{class-string}>
     */
    public static function drivers(): array
    {
        return ['claude' => [PrintDriver::class], 'codex' => [ExecDriver::class]];
    }
}
