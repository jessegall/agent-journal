<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\ModelCreateThenReadScan;
use Tests\Fixtures\ModelCreateThenRead\Track;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;

final class ModelCreateThenReadTest extends TestCase
{
    #[TimeLimit(seconds: 30, reason: 'Reads every application and domain statement block through the scan cache.')]
    public function test_a_model_creation_is_used_or_the_model_owns_the_locked_read(): void
    {
        $folders = [app_path(), ...DomainFileReader::domainCode()];
        $findings = ArchitectureTester::findingsInFolders(ModelCreateThenReadScan::class, $folders);

        $this->assertNoResults(array_filter($findings), 'Keep the created model or combine the creation and locked read.');
    }

    public function test_it_finds_the_discarded_creation_before_reading_the_same_model(): void
    {
        $path = base_path('tests/Fixtures/ModelCreateThenRead/TrackWriter.php');

        $findings = ArchitectureTester::findings(ModelCreateThenReadScan::class, [$path]);

        $this->assertSame(['13:'.class_basename(Track::class)], $findings);
    }
}
