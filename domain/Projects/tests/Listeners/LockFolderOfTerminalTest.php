<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Listeners;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\Enums\HookType;
use App\Engine\Testing\Attributes\ListenerTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\CreateStorageLock\CreateStorageLockCommand;
use Domain\Projects\Data\CreateStorageLockData;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Listeners\LockFolderOfTerminal;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Str;

#[ListenerTest(LockFolderOfTerminal::class)]
final class LockFolderOfTerminalTest extends EngineTestCase
{
    use SeedsStorage;

    public function test_a_terminal_program_holds_the_linked_folder_until_it_ended_its_session(): void
    {
        $terminal = $this->actor();
        $project = $this->readyProject();
        $runId = $this->startTerminal($terminal, $project);

        $this->assertDatabaseHas('storage_locks', [
            'actor_id' => $terminal->actorId(),
            'holder_name' => $terminal->name(),
        ]);

        $call = new HookCall(
            HookType::SessionEnded->value,
            [],
            ToolType::Other,
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        $this->dispatch(new RecordHookCallCommand($runId, $call, HookResponse::neutral()));

        $this->assertDatabaseMissing('storage_locks', ['actor_id' => $terminal->actorId()]);
    }

    public function test_an_agent_is_refused_the_folder_with_the_terminals_name_while_it_runs(): void
    {
        $terminal = $this->actor();
        $project = $this->readyProject();
        $agent = $this->actor();

        $this->startTerminal($terminal, $project);

        $data = CreateStorageLockData::new($agent->name());

        $this->expectExceptionObject(ProjectRefused::folderLockedBy($terminal->name()));

        $this->dispatch(
            new CreateStorageLockCommand($project->id, $project->getFolderStorage()->id, $agent->actorId(), $data),
        );
    }

    /**
     * Starts a program of the actor in the user's own terminal, in the project's linked folder.
     */
    private function startTerminal(Actor $actor, Project $project): string
    {
        $driver = $this->app->make(AccountProviderRegistry::class)->all()[0]->terminalDriver();

        return $this->dispatch(new CreateDriverRunCommand(
            $actor->actorId(),
            Str::random(),
            DriverRun::hashOf(Str::random()),
            $driver,
            DriverRunType::Terminal,
            workingFolder: $project->folderLocation(),
        ))->id;
    }
}
