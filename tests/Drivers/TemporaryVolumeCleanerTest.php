<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\TemporaryVolumeCleaner;
use App\Engine\Docker\Dto\VolumeInspection;
use App\Engine\Docker\Enums\VolumeLabel;
use App\Engine\Docker\Enums\VolumePurpose;
use App\Engine\Presence\Models\ActorPresence;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;

#[TestSubject(TemporaryVolumeCleaner::class)]
final class TemporaryVolumeCleanerTest extends AgentContainerTestCase
{
    use CountsDatabaseQueries;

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

    #[WritesRecords('an agent whose program gave no sign at all, which no command can say')]
    public function test_a_round_asks_once_which_agents_worked_however_many_volumes_there_are(): void
    {
        $actorId = $this->workingAgent();

        $this->dispatch(new EndDriverRunCommand(DriverRun::query()->openOfActor($actorId)->firstOrFail()->id));

        ActorPresence::query()->forActor($actorId)->delete();

        $volume = array_find(
            $this->docker->volumes,
            static fn (VolumeInspection $one): bool => $one->hasPurpose(VolumePurpose::Temporary->value),
        );

        foreach (range(1, 5) as $number) {
            $labels = [...$volume->labels, VolumeLabel::Storage->value => "gone-{$number}"];

            $this->docker->volumes[] = new VolumeInspection("{$volume->name}-{$number}", $volume->createdAt, $labels);
        }

        $queries = $this->queriesOn('driver_runs', $this->clean(...));

        $rounds = array_filter($queries, static fn (string $query): bool => str_contains($query, 'distinct'));

        $this->assertCount(1, $rounds);
        $this->assertCount(5, $this->docker->removedVolumes);
    }

    private function clean(): void
    {
        $this->app->make(TemporaryVolumeCleaner::class)();
    }
}
