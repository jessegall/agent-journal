<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\UnusedAgentContainerCleaner;
use App\Engine\Presence\Commands\RecordActorPresence\RecordActorPresenceCommand;
use App\Engine\Presence\Models\ActorPresence;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;

#[TestSubject(UnusedAgentContainerCleaner::class)]
final class UnusedAgentContainerCleanerTest extends AgentContainerTestCase
{
    #[WritesRecords('an agent whose program gave no sign at all, which no command can say')]
    public function test_the_container_of_an_agent_that_is_offline_without_a_turn_is_stopped(): void
    {
        $actorId = $this->workingAgent();

        $this->travel(6)->minutes();
        $this->dispatch(new EndDriverRunCommand(DriverRun::query()->openOfActor($actorId)->firstOrFail()->id));

        ActorPresence::query()->forActor($actorId)->delete();

        $this->clean();

        $this->assertSame(['container-1'], $this->docker->removedContainers);
    }

    #[WritesRecords('an agent whose program gave no sign at all, which no command can say')]
    public function test_the_container_of_an_agent_at_work_stays_also_without_a_sign_of_it(): void
    {
        $actorId = $this->workingAgent();

        ActorPresence::query()->forActor($actorId)->delete();

        $this->travel(6)->minutes();
        $this->clean();

        $this->assertSame([], $this->docker->removedContainers);
    }

    public function test_the_container_of_an_agent_that_is_online_between_two_turns_stays(): void
    {
        $actorId = $this->workingAgent();

        $this->travel(6)->minutes();
        $this->dispatch(new EndDriverRunCommand(DriverRun::query()->openOfActor($actorId)->firstOrFail()->id));

        $this->dispatch(new RecordActorPresenceCommand($actorId));

        $this->clean();

        $this->assertSame([], $this->docker->removedContainers);
    }

    /**
     * Has the cleaner go round once.
     */
    private function clean(): void
    {
        $this->app->make(UnusedAgentContainerCleaner::class)();
    }
}
