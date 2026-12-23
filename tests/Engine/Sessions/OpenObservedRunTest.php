<?php

declare(strict_types=1);

namespace Tests\Engine\Sessions;

use App\Engine\Options\None;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Commands\OpenObservedRun\OpenObservedRunCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(OpenObservedRunCommand::class)]
final class OpenObservedRunTest extends EngineTestCase
{
    use RecordsNativeChildren;

    public function test_a_subagent_has_one_open_run_in_the_driver_of_its_host_and_it_ends_with_it(): void
    {
        $this->actor();

        $host = $this->host();
        $hostRunId = $this->runOf($host->actorId, 'claude', None::create());
        $child = $this->startedChildOf($host, $hostRunId);
        $command = new OpenObservedRunCommand($child->actorId, $hostRunId, '01JAAAAAAAAAAAAAAAAAAAAAAA', 'key');

        $opened = $this->dispatch($command);

        $this->assertSame($opened->id, $this->dispatch($command)->id);

        $run = DriverRun::query()->findOrFail($opened->id);

        $this->assertSame($child->actorId, $run->actor_id);
        $this->assertSame(DriverRunType::Observed, $run->type);
        $this->assertSame(DriverRun::query()->findOrFail($hostRunId)->driver, $run->driver);

        $this->dispatch(new EndDriverRunCommand($hostRunId));

        $this->assertTrue($run->refresh()->is_ended);
    }
}
