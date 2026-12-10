<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\PruningThroughModelScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * Records are pruned only through their model: a model uses Laravel's Prunable or MassPrunable with its prunable()
 * query, and PruneModels prunes every one. No retention or expiry class deletes records, and no console command prunes
 * one model on its own.
 */
#[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
final class PruningThroughModelsTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/PruningThroughModels';

    private const string FIX = 'Give the model Prunable or MassPrunable with its prunable() query, so PruneModels prunes it:';

    public function test_a_retention_class_that_deletes_is_found_and_a_prunable_model_is_not(): void
    {
        $this->assertSame(['NoteRetention'], self::findingsIn([base_path(self::FIXTURES)]));
    }

    public function test_records_are_pruned_only_through_their_model(): void
    {
        $found = self::findingsIn([app_path(), ...DomainFileReader::domainCode()]);

        $this->assertNoResults($found, self::FIX);
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private static function findingsIn(array $folders): array
    {
        $found = [];

        foreach (ArchitectureTester::findingsInFolders(PruningThroughModelScan::class, $folders) as $findings) {
            array_push($found, ...$findings);
        }

        sort($found);

        return $found;
    }
}
