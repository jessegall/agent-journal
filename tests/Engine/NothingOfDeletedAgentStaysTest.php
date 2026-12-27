<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Drivers\Claude\TerminalDriver;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Drivers\AgentContainer;
use App\Engine\Options\None;
use App\Engine\Presence\Commands\RecordActorPresence\RecordActorPresenceCommand;
use App\Engine\Publishing\AgentFileInstaller;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\Commands\PushRootStates\PushRootStatesCommand;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Data\DeleteAgentData;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Domain\Memory\Commands\CreateMemory\CreateMemoryCommand;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Illuminate\Support\Facades\File;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DeleteAgentCommand::class)]
final class NothingOfDeletedAgentStaysTest extends EngineTestCase
{
    use RecordsNativeChildren;
    use SeedsProfiles;

    public function test_nothing_an_agent_kept_to_work_with_stays(): void
    {
        $root = $this->temporaryRoots();
        $agent = $this->agentInOpenTerminal();
        $actorId = $agent->actorId();
        $keptActorId = $this->agentInOpenTerminal()->actorId();

        $this->useEverything($actorId, $root);
        $this->useEverything($keptActorId, $root);

        $kept = [
            'actor_presences',
            'actor_frames',
            'agent_sessions',
            'agent_publications',
            'agent_profiles',
            'memories',
        ];

        foreach ($kept as $table) {
            $this->assertDatabaseHas($table, ['actor_id' => $actorId]);
        }

        $this->dispatch(new DeleteAgentCommand($agent->id, DeleteAgentData::new(true)));

        foreach ($kept as $table) {
            $this->assertDatabaseMissing($table, ['actor_id' => $actorId]);
            $this->assertDatabaseHas($table, ['actor_id' => $keptActorId]);
        }

        $this->assertDatabaseHas('driver_runs', ['actor_id' => $actorId]);
        $this->assertDirectoryDoesNotExist(new AgentContainer($actorId)->sharedFolderIn("{$root}/stdio"));
        $this->assertDirectoryExists(new AgentContainer($keptActorId)->sharedFolderIn("{$root}/stdio"));
        $this->assertDirectoryDoesNotExist("{$root}/published/{$actorId}");
        $this->assertDirectoryExists("{$root}/published/{$keptActorId}");
    }

    /**
     * Has the folders of agents under the test storage, and gives where.
     */
    private function temporaryRoots(): string
    {
        $root = storage_path('framework/testing/agents-'.uniqid());

        config([
            'journal.accounts.driver_stdio_root' => "{$root}/stdio",
            'journal.publishing.root' => "{$root}/published",
        ]);

        $this->beforeApplicationDestroyed(static fn () => File::deleteDirectory($root));

        return $root;
    }

    /**
     * The agent works: it is online on a profile, with a session, frames, files of its own and something it remembers.
     */
    private function useEverything(string $actorId, string $root): void
    {
        $actor = $this->app->make(ActorResolver::class)->findActor($actorId)->get();
        $profile = $this->profile([]);

        $this->dispatch(new RecordActorPresenceCommand($actorId));
        $this->dispatch(new PushRootStatesCommand($actorId));
        $this->dispatch(new AddProfileAgentCommand($profile->id, $actorId));

        $this->recordSession($actor, TerminalDriver::class, "session-{$actorId}");

        $this->app->make(AgentFileInstaller::class)->install($actor, 0);

        $this->asActor($actor, fn () => $this->dispatch(new CreateMemoryCommand(CreateMemoryData::new('A fact.', 9))));

        File::ensureDirectoryExists(new AgentContainer($actorId)->processesFolderIn("{$root}/stdio"));
    }

    /**
     * An agent on a terminal driver whose terminal run has not ended.
     */
    private function agentInOpenTerminal(): AgentResource
    {
        $agent = $this->dispatch(
            new CreateAgentCommand(
                $this->accountId(),
                CreateAgentData::new(driver: TerminalDriver::class, model: 'haiku', effort: 'low', name: 'Ada'),
            ),
        );

        $run = new CreateDriverRunCommand(
            $agent->actorId(),
            'chat',
            DriverRun::hashOf("token of {$agent->id}"),
            TerminalDriver::class,
            DriverRunType::Terminal,
            workingFolder: None::create(),
        );

        $this->dispatch($run);

        return $agent;
    }
}
