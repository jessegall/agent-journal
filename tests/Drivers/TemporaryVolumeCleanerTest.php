<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\TemporaryVolumeCleaner;
use App\Engine\Presence\Models\ActorPresence;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;

#[TestSubject(TemporaryVolumeCleaner::class)]
final class TemporaryVolumeCleanerTest extends AgentContainerTestCase
{
    #[WritesRecords('an agent whose program gave no sign at all, which no command can say')]
    public function test_the_temporary_files_of_an_agent_go_a_day_after_its_last_run(): void
    {
        $actorId = $this->workingAgent();

        $this->travel(2)->days();
        $this->clean();
        $this->assertSame([], $this->docker->removedVolumes);

        $this->dispatch(new EndDriverRunCommand(DriverRun::query()->openOfActor($actorId)->firstOrFail()->id));

        ActorPresence::query()->forActor($actorId)->delete();

        $this->travel(23)->hours();
        $this->clean();
        $this->assertSame([], $this->docker->removedVolumes);

        $this->travel(2)->hours();
        $this->clean();
        $this->assertCount(1, $this->docker->removedVolumes);
    }

    #[WritesRecords('an agent whose program gave no sign at all, which no command can say')]
    public function test_a_volume_a_container_still_has_stays(): void
    {
        $actorId = $this->workingAgent();

        $this->dispatch(new EndDriverRunCommand(DriverRun::query()->openOfActor($actorId)->firstOrFail()->id));

        ActorPresence::query()->forActor($actorId)->delete();

        $this->docker->volumesInUse = array_column($this->docker->volumes, 'name');

        $this->travel(2)->days();
        $this->clean();
        $this->assertSame([], $this->docker->removedVolumes);
    }

    private function clean(): void
    {
        $this->app->make(TemporaryVolumeCleaner::class)();
    }
}
