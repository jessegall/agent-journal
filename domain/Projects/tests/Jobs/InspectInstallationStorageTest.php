<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Jobs;

use App\Engine\Docker\Dtos\VolumeInspection;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Dtos\CreateProjectStorage;
use Domain\Projects\Enums\StorageType;
use Domain\Projects\Enums\VolumeFault;
use Domain\Projects\Jobs\InspectInstallationStorage;
use Domain\Projects\Models\UnusedVolume;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Contracts\Bus\Dispatcher;

#[Tests(InspectInstallationStorage::class)]
final class InspectInstallationStorageTest extends EngineTestCase
{
    use SeedsStorage;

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

    public function test_a_restore_test_left_behind_can_be_made_again_and_a_copy_in_use_is_not_unused(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $docker = $this->agentsDocker();
        $copy = $this->readyCopy($project, $docker);

        $docker->volumes = [
            ...$docker->volumes,
            $this->volumeOfInstallation('journal-restore-test', ['journal.purpose' => 'restore-test']),
        ];

        $this->inspection();

        $faults = UnusedVolume::query()->byName()->get()->pluck('fault', 'name')->all();

        $this->assertSame(VolumeFault::LeftAfterWork, $faults['journal-restore-test']);
        $this->assertArrayNotHasKey($copy->location, $faults);
    }

    private function inspection(): void
    {
        $this->app->make(Dispatcher::class)->dispatchSync(new InspectInstallationStorage());
    }
}
