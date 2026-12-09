<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\LockReadScan;
use Tests\Support\ScanCache\DomainFileReader;

/**
 * Every read that locks its records starts with Model::locked(), so a lock reads the same on every model; only the
 * journal builder and the model's own lock() call Laravel's lock.
 */
final class LockQueriesTest extends TestCase
{
    public function test_every_locking_read_starts_with_locked(): void
    {
        $folders = [app_path(), ...DomainFileReader::domainCode()];
        $builder = [app_path('Models/Support/JournalBuilder.php'), app_path('Models/Support/Concerns/BuildsJournalQueries.php')];
        $files = array_values(array_diff(DomainFileReader::in($folders), $builder));
        $findings = ArchitectureTester::findings(LockReadScan::class, $files);

        $this->assertNoResults($findings, implode("\n", $findings));
    }

    public function test_a_lock_past_the_builder_is_found(): void
    {
        $fixture = dirname(__DIR__).'/Fixtures/Architecture/LockReads/LockingRead.php';
        $findings = ArchitectureTester::findings(LockReadScan::class, [$fixture]);

        $this->assertSame(["{$fixture}:18"], self::locationsOf($findings));
    }
}
