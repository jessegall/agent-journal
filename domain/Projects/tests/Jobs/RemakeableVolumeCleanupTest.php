<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Jobs;

use App\Engine\Docker\Data\VolumeInspectionData;
use App\Engine\Docker\Dto\VolumeInspection;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\RecordUnusedVolumes\RecordUnusedVolumesCommand;
use Domain\Projects\Data\RecordUnusedVolumesData;
use Domain\Projects\Enums\VolumeFault;
use Domain\Projects\Jobs\RemakeableVolumeCleanup;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Bus;
use Tests\Drivers\SeenDocker;

#[Tests(RemakeableVolumeCleanup::class)]
final class RemakeableVolumeCleanupTest extends EngineTestCase
{
    use SeedsStorage;

    /**
     * The made at.
     */
    private const string MADE_AT = '2026-12-09T09:24:16Z';

    public function test_a_volume_that_can_be_made_again_goes_once_it_is_still_unused_after_the_waiting_days(): void
    {
        $this->actor();

        $this->readyProject();

        $docker = $this->agentsDocker();
        $volume = $this->leftVolumeIn($docker, 'journal-restore-test');

        $this->travel(8)->days();
        $this->runJob();

        $this->assertSame([$volume->name], $docker->removedVolumes);
    }

    public function test_a_volume_first_seen_within_the_waiting_days_stays(): void
    {
        $this->actor();

        $this->readyProject();

        $docker = $this->agentsDocker();

        $this->leftVolumeIn($docker, 'journal-restore-test');
        $this->travel(2)->days();
        $this->runJob();

        $this->assertSame([], $docker->removedVolumes);
    }

    public function test_a_volume_made_again_since_it_was_seen_stays(): void
    {
        $this->actor();

        $this->readyProject();

        $docker = $this->agentsDocker();
        $volume = $this->leftVolumeIn($docker, 'journal-restore-test');

        $docker->volumes = [new VolumeInspection($volume->name, '2026-12-20T10:00:00Z', $volume->labels)];

        $this->travel(8)->days();
        $this->runJob();

        $this->assertSame([], $docker->removedVolumes);
    }

    public function test_nothing_goes_while_the_journal_holds_no_project(): void
    {
        $this->actor();

        $docker = $this->agentsDocker();

        $this->leftVolumeIn($docker, 'journal-restore-test');
        $this->travel(8)->days();
        $this->runJob();

        $this->assertSame([], $docker->removedVolumes);
    }

    /**
     * A restore test volume left behind, as the agents' Docker holds it and an inspection wrote it down.
     */
    private function leftVolumeIn(SeenDocker $docker, string $name): VolumeInspection
    {
        $volume = $this->volumeOfInstallation($name, ['journal.purpose' => 'restore-test']);
        $volume = new VolumeInspection($volume->name, self::MADE_AT, $volume->labels);

        $docker->volumes = [$volume];

        Bus::fake([RemakeableVolumeCleanup::class]);

        $data = RecordUnusedVolumesData::from([
            'volumes' => [
                [
                    'name' => $name,
                    'fault' => VolumeFault::LeftAfterWork,
                    'madeAt' => self::MADE_AT,
                    'inspection' => VolumeInspectionData::fromVolumeInspection($volume),
                ],
            ],
        ]);

        $this->dispatch(new RecordUnusedVolumesCommand($data));

        return $volume;
    }

    /**
     * Runs the clean-up.
     */
    private function runJob(): void
    {
        $this->app->call([new RemakeableVolumeCleanup(), 'handle']);
    }
}
