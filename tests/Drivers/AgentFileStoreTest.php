<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\AgentFileStore;
use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\CurrentActor;
use App\Engine\Drivers\Accounts\Contracts\LoginFileWriter;
use App\Engine\Drivers\Accounts\Exceptions\AccountRefused;
use App\Engine\Drivers\AgentContainer;
use App\Engine\Options\None;
use App\Engine\Presence\Models\ActorPresence;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Models\AgentSession;
use App\Engine\Sessions\Models\DriverRun;
use Mockery;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;

#[TestSubject(AgentFileStore::class)]
final class AgentFileStoreTest extends AgentContainerTestCase
{
    private const string SESSION_ID = '0f9c2d1e-6a55-4a7f-9a55-0c1d2e3f4a5b';

    public function test_the_files_of_an_agent_go_once_it_does_not_work_and_its_session_is_forgotten(): void
    {
        $actorId = $this->workingAgent();
        $folder = $this->sharedFolderOf($actorId);
        $logins = $this->loginsWithSession();
        $store = $this->app->make(AgentFileStore::class);

        $this->assertSame([strtolower($actorId)], $store->actorIds());

        $store->removeUnused($actorId);
        $this->assertDirectoryExists($folder);
        $logins->shouldNotHaveReceived('removeSession');

        $this->leave($actorId);

        $store->removeUnused($actorId);

        $logins->shouldHaveReceived('removeSession')->with(self::SESSION_ID, Mockery::type('array'))->once();

        $this->assertSame(['container-1'], $this->docker->removedContainers);
        $this->assertSame(0, AgentSession::query()->count());
        $this->assertDirectoryDoesNotExist($folder);
        $this->assertSame([], $store->actorIds());
    }

    public function test_the_folder_and_the_session_stay_when_the_transcripts_cannot_be_removed(): void
    {
        $actorId = $this->workingAgent();

        $this->loginsWithSession()->allows('removeSession')->andThrow(AccountRefused::sessionNotRemoved());

        $this->leave($actorId);

        $store = $this->app->make(AgentFileStore::class);

        $this->assertThrows(static fn () => $store->removeUnused($actorId), AccountRefused::class);
        $this->assertSame(1, AgentSession::query()->count());
        $this->assertDirectoryExists($this->sharedFolderOf($actorId));
    }

    /**
     * Gives the signed-in agent a session, and stands in for what keeps the transcripts.
     */
    private function loginsWithSession(): Mockery\MockInterface
    {
        $agent = $this->app->make(CurrentActor::class)->actor();

        $this->recordSession($agent, StreamJsonDriver::class, self::SESSION_ID, None::create());

        $logins = Mockery::spy(LoginFileWriter::class);

        $this->app->instance(LoginFileWriter::class, $logins);

        return $logins;
    }

    /**
     * Ends the turns of the agent, which goes offline.
     */
    #[WritesRecords('an agent whose program gave no sign at all, which no command can say')]
    private function leave(string $actorId): void
    {
        foreach (DriverRun::query()->openOfActor($actorId)->get() as $run) {
            $this->dispatch(new EndDriverRunCommand($run->id));
        }

        ActorPresence::query()->forActor($actorId)->delete();
    }

    private function sharedFolderOf(string $actorId): string
    {
        $root = config()->string('journal.accounts.driver_stdio_root');

        return new AgentContainer($actorId)->sharedFolderIn($root);
    }
}
