<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use Domain\Projects\Commands\StartFolderWork\StartFolderWorkCommand;
use Domain\Projects\Enums\FolderWorkStatus;
use Domain\Projects\Models\ProjectLink;
use Domain\Projects\Support\FolderWorkQueue;
use Domain\Projects\Tests\Support\PlaysFolderMachine;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(StartFolderWorkCommand::class)]
final class StartFolderWorkTest extends EngineTestCase
{
    use PlaysFolderMachine;

    public function test_the_command_waits_for_the_machine_as_the_work_of_the_agent(): void
    {
        [$project, $agent] = $this->agentOnMachine();

        $started = $this->asActor($agent, fn () => $this->dispatch(new StartFolderWorkCommand('ls')));
        $digest = ProjectLink::digestOf($this->agentsKeyOf($project));
        $work = $this->app->make(FolderWorkQueue::class)->find($digest, $started->id)->get();

        $this->assertSame($agent->actorId(), $work->actorId);
        $this->assertSame('ls', $work->command);
        $this->assertSame(FolderWorkStatus::Waiting, $work->status);
    }
}
