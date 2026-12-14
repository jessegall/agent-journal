<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Jobs;

use App\Engine\Docker\Dtos\VolumeInspection;
use App\Engine\Projects\Models\ScratchVolume;
use App\Engine\Projects\ScratchVolumeResolver;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Dtos\CreateProjectStorage;
use Domain\Projects\Enums\StorageType;
use Domain\Projects\Enums\VolumeFault;
use Domain\Projects\Jobs\InspectInstallationStorage;
use Domain\Projects\Models\UnusedVolume;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Support\Collection;

#[Tests(InspectInstallationStorage::class)]
final class InspectInstallationStorageTest extends EngineTestCase
{
    use SeedsStorage;

    private const string EVERY_HALF_HOUR = '*/30 * * * *';

    public function test_each_unused_volume_is_written_down_with_why_and_none_is_touched(): void
    {
        $this->actor();

        $docker = $this->agentsDocker();
        $project = $this->projectIn('/projects/atlas');
        $known = $project->createStorage(CreateProjectStorage::of(StorageType::Volume, 'journal-known'));

        $project->createStorage(CreateProjectStorage::of(StorageType::Volume, 'journal-changed'));

        $docker->volumes = [
            $this->volumeOfInstallation('journal-known', [
                'journal.storage' => $known->id,
                'journal.generation' => $known->generation,
            ]),
            $this->volumeOfInstallation('journal-changed', ['journal.storage' => 'another']),
            $this->volumeOfInstallation('journal-left'),
            new VolumeInspection('journal-elsewhere', '2026-12-09T09:24:16Z', ['journal.installation' => 'another']),
        ];

        $this->inspection();

        $faults = UnusedVolume::query()->byName()->get()->pluck('fault', 'name')->all();

        $this->assertSame([
            'journal-changed' => VolumeFault::WrongLabels,
            'journal-known' => VolumeFault::LeftAfterWork,
            'journal-left' => VolumeFault::NotRecorded,
        ], $faults);

        $this->assertCount(4, $docker->volumes);
    }

    public function test_the_inspection_runs_by_itself_every_half_hour(): void
    {
        $events = new Collection($this->app->make(Schedule::class)->events());
        $inspection = $events->sole(static fn (Event $event): bool => $event->description === InspectInstallationStorage::class);

        $this->assertSame(self::EVERY_HALF_HOUR, $inspection->expression);
    }

    public function test_a_volume_that_is_gone_is_forgotten(): void
    {
        $this->actor();

        $docker = $this->agentsDocker();

        $docker->volumes = [$this->volumeOfInstallation('journal-left')];

        $this->inspection();

        $docker->volumes = [];

        $this->inspection();

        $this->assertDatabaseCount('unused_volumes', 0);
    }

    public function test_a_restore_test_left_behind_can_be_made_again_and_storage_in_use_is_not_unused(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $docker = $this->agentsDocker();
        $copy = $this->readyCopy($project, $docker);

        $docker->volumes = [
            ...$docker->volumes,
            $this->volumeOfInstallation('journal-restore-test', ['journal.purpose' => 'restore-test']),
            $this->volumeOfInstallation('journal-disk-probe', ['journal.purpose' => 'disk-probe']),
        ];

        $this->inspection();

        $faults = UnusedVolume::query()->byName()->get()->pluck('fault', 'name')->all();

        $this->assertSame(VolumeFault::LeftAfterWork, $faults['journal-restore-test']);
        $this->assertArrayNotHasKey($copy->location, $faults);
        $this->assertArrayNotHasKey('journal-disk-probe', $faults);
    }

    public function test_the_folder_an_agent_keeps_its_files_in_is_not_unused_while_the_journal_knows_it(): void
    {
        $docker = $this->agentsDocker();
        $name = $this->app->make(ScratchVolumeResolver::class)->volumeOf($this->actor()->getKey());

        $this->inspection();
        $this->assertDatabaseCount('unused_volumes', 0);

        ScratchVolume::query()->delete();

        $this->inspection();
        $this->assertDatabaseHas('unused_volumes', ['name' => $name, 'fault' => VolumeFault::NotRecorded->value]);
        $this->assertCount(1, $docker->volumes);
    }

    private function inspection(): void
    {
        $this->app->make(Dispatcher::class)->dispatchSync(new InspectInstallationStorage());
    }
}
