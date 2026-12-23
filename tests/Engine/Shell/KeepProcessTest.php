<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Commands\KeepProcess\KeepProcessCommand;
use App\Engine\Shell\Commands\RequestProcessReview\RequestProcessReviewCommand;
use App\Engine\Shell\Events\ProcessKept;
use Tests\Drivers\AgentContainerTestCase;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\MovesCommandsToBackground;

#[CommandTest(KeepProcessCommand::class)]
final class KeepProcessTest extends AgentContainerTestCase
{
    use MovesCommandsToBackground;

    public function test_the_time_of_the_command_starts_again(): void
    {
        $this->workingAgent();

        $moved = $this->moveCommandToBackground(DriverRun::query()->sole()->id);

        $this->travel(60)->minutes();
        $this->dispatch(new RequestProcessReviewCommand($moved->id));
        $this->assertFalse($moved->refresh()->hasRunUnansweredFor(60));

        $this->travel(60)->minutes();
        $this->assertTrue($moved->hasRunUnansweredFor(60));

        $this->recordEvents();
        $this->dispatch(new KeepProcessCommand($moved->id));

        $moved->refresh();

        $this->assertFalse($moved->hasRunUnansweredFor(60));
        $this->assertRaised(ProcessKept::class);
    }
}
