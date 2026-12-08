<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\IdOnlyReadScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * No command handler reads a record only for its id: the command already carries it under the name its #[Bind]
 * reads, and each child command reads and refuses a missing record itself.
 */
#[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
final class IdOnlyReadsTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/IdOnlyReads';

    private const string FIX = 'Replace each with its command id: php tools/refactoring/id-only-reads.php --apply app domain';

    public function test_a_read_used_only_for_its_id_is_found_and_one_that_changes_its_record_or_reads_more_is_not(): void
    {
        $expected = IdOnlyReadScan::findingOf(['handler' => 'HandOverNoteHandler', 'variable' => 'note', 'id' => '$command->noteId']);

        $this->assertSame([$expected], self::findingsIn([base_path(self::FIXTURES)]));
    }

    public function test_no_handler_reads_a_record_only_for_its_id(): void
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

        foreach (ScanCache::findingsInFolders(new IdOnlyReadScan(), $folders) as $findings) {
            array_push($found, ...$findings);
        }

        sort($found);

        return $found;
    }
}
