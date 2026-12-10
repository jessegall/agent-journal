<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\IdOnlyReadScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tools\Refactoring\PHP\Tools\IdOnlyReads;
use Tests\Architecture\TestCase;

/**
 * No command handler reads a record only for its id: the command already carries it under the name its #[Bind]
 * reads, and each child command reads and refuses a missing record itself.
 */
#[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
final class IdOnlyQueriesTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/IdOnlyReads';

    private const string FIX = 'Replace each read with its command id, then delete the unread resolvers: run php tools/refactor id-only-reads --apply --in=app,domain';

    public function test_a_read_used_only_for_its_id_and_an_unread_resolver_are_found_and_a_read_that_changes_its_record_is_not(): void
    {
        $read = IdOnlyReadScan::findingOf(['handler' => 'HandOverNoteHandler', 'variable' => 'note', 'id' => '$command->noteId']);
        $unread = IdOnlyReadScan::unreadFindingOf(['handler' => 'ForwardNoteHandler', 'name' => 'note', 'resolver' => 'NoteResolver', 'locked' => true]);
        $expected = [$unread, $read];

        $this->assertSame($expected, self::findingsIn([base_path(self::FIXTURES)]));
    }

    public function test_the_tool_leaves_the_fixtures_with_nothing_to_find(): void
    {
        $found = self::findingsAfterTool(new IdOnlyReads(), IdOnlyReadScan::class, [self::FIXTURES]);

        $this->assertSame([], $found);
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

        foreach (ArchitectureTester::findingsInFolders(IdOnlyReadScan::class, $folders) as $findings) {
            array_push($found, ...$findings);
        }

        sort($found);

        return $found;
    }
}
