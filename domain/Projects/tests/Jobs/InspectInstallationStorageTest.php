<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Jobs;

use App\Engine\Docker\Dtos\VolumeInspection;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Enums\StorageType;
use Domain\Projects\Enums\VolumeFault;
use Domain\Projects\Jobs\InspectInstallationStorage;
use Domain\Projects\Models\UnknownVolume;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Contracts\Bus\Dispatcher;

#[Tests(InspectInstallationStorage::class)]
final class InspectInstallationStorageTest extends EngineTestCase
{
    use SeedsStorage;

    public function test_a_volume_no_project_names_and_one_with_wrong_labels_need_a_look_and_stay(): void
    {
        $this->actor();

        $docker = $this->agentsDocker();
        $project = $this->projectIn('/projects/atlas');
        $known = $project->createStorage(StorageType::Volume, 'journal-known');

        $project->createStorage(StorageType::Volume, 'journal-changed');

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

        $faults = UnknownVolume::query()->byName()->get()->pluck('fault', 'name')->all();

        $this->assertSame([
            'journal-changed' => VolumeFault::WrongLabels,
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

        $this->assertDatabaseCount('unknown_volumes', 0);
    }

    private function inspection(): void
    {
        $this->app->make(Dispatcher::class)->dispatchSync(new InspectInstallationStorage());
    }
}
