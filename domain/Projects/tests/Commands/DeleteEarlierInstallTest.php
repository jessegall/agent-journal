<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Docker\Dto\VolumeInspection;
use Domain\Projects\Commands\DeleteEarlierInstall\DeleteEarlierInstallCommand;
use Domain\Projects\Events\UnusedVolumesDeleted;
use Domain\Projects\Models\UnusedVolume;
use Domain\Projects\Tests\Support\SeedsEarlierInstalls;
use Domain\Projects\Tests\Support\SeedsStorage;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(DeleteEarlierInstallCommand::class)]
final class DeleteEarlierInstallTest extends EngineTestCase
{
    use SeedsEarlierInstalls;
    use SeedsStorage;

    public function test_all_one_install_left_goes_and_what_another_left_stays(): void
    {
        $this->assertDeletedWith('journal-a1', ['journal-a1', 'journal-a2']);
    }

    public function test_the_volumes_without_a_label_go_together_and_no_other(): void
    {
        $this->assertDeletedWith('docker-1', ['docker-1', 'docker-2']);
    }

    /**
     * Asserts that deleting the install of the volume removes exactly these volumes.
     *
     * @param  string  $name
     * @param  list<string>  $removed
     */
    private function assertDeletedWith(string $name, array $removed): void
    {
        $this->actor();

        $docker = $this->agentsDocker();

        $docker->volumes = [
            self::leftBy('first', 'journal-a1', 17),
            self::leftBy('first', 'journal-a2', 20),
            self::leftBy('second', 'journal-b1', 12),
            new VolumeInspection('docker-1', '2026-12-10T09:24:16Z'),
            new VolumeInspection('docker-2', '2026-12-11T09:24:16Z'),
        ];

        $this->recordLeft(...$docker->volumes);
        $this->recordEvents();

        $volume = UnusedVolume::query()->named($name)->sole();

        $this->dispatch(new DeleteEarlierInstallCommand($volume->id));

        $kept = array_diff(array_column($docker->volumes, 'name'), $removed);

        $this->assertEqualsCanonicalizing($removed, $docker->removedVolumes);
        $this->assertEqualsCanonicalizing($kept, UnusedVolume::query()->pluck('name')->all());
        $this->assertRaised(UnusedVolumesDeleted::class);
    }
}
