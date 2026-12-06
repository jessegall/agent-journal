<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\LockReadScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ScanCache;

/**
 * Every read that locks its records starts with Model::locked(), so a lock reads the same on every model; only the
 * journal builder and the model's own lock() call Laravel's lock.
 */
final class LockReadsTest extends TestCase
{
    public function test_every_locking_read_starts_with_locked(): void
    {
        $folders = [app_path(), ...DomainFileReader::domainCode()];
        $builder = [app_path('Support/Eloquent/JournalBuilder.php'), app_path('Support/Eloquent/Concerns/BuildsJournalQueries.php')];
        $files = array_values(array_diff(DomainFileReader::in($folders), $builder));
        $findings = ScanCache::findings(new LockReadScan(), $files);

        $this->assertNoResults($findings, implode("\n", $findings));
    }

    public function test_a_lock_past_the_builder_is_found(): void
    {
        $fixture = dirname(__DIR__).'/Fixtures/Architecture/LockReads/LockingReads.php';
        $findings = ScanCache::findings(new LockReadScan(), [$fixture]);

        $this->assertSame(["{$fixture}:18"], self::locationsOf($findings));
    }
}
