<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Models;

use App\Engine\Docker\Dto\VolumeInspection;
use Domain\Projects\Models\UnusedVolume;
use Domain\Projects\Tests\Support\SeedsEarlierInstalls;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UnusedVolume::class)]
final class InstallOfUnusedVolumesMigrationTest extends EngineTestCase
{
    use SeedsEarlierInstalls;
    use SeedsStorage;

    /**
     * The migration of the test, by its path in the domain.
     */
    private const string MIGRATION = '2027_02_10_110000_keep_the_install_and_the_size_of_unused_volumes.php';

    public function test_a_volume_that_was_listed_before_gets_the_install_its_label_names(): void
    {
        $this->actor();
        $this->agentsDocker();

        $this->recordLeft(
            self::leftBy('first', 'journal-a1', 17),
            new VolumeInspection('docker-1', '2026-12-10T09:24:16Z'),
        );

        Schema::dropColumns('unused_volumes', ['installation_id', 'size_bytes']);

        $migration = require base_path('domain/Projects/database/migrations/'.self::MIGRATION);

        $migration->up();

        $installs = UnusedVolume::query()->orderBy('name')->get()->map(
            static fn (UnusedVolume $volume): string => $volume->installKey(),
        );

        $this->assertSame([UnusedVolume::UNKNOWN_INSTALL, 'first'], $installs->all());
    }
}
