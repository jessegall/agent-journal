<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\PassThroughHandlerScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * No command handler only hands on to one other command: such a command is merged into the one it yields, which takes
 * its entry, policy and callers. A composite that yields two or more commands as the steps of one action stays.
 */
#[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
final class PassThroughHandlersTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/PassThroughHandlers';

    public function test_a_pass_through_is_found_and_a_composite_or_a_handler_that_works_is_not(): void
    {
        $this->assertSame(
            [PassThroughHandlerScan::findingOf('ForwardNoteHandler', 'ArchiveNoteCommand')],
            self::findingsIn([base_path(self::FIXTURES)]),
        );
    }

    public function test_no_handler_only_hands_on_to_one_other_command(): void
    {
        $found = self::findingsIn([app_path(), ...DomainFileReader::domainCode()]);

        $this->assertNoResults($found, 'Merge each into the command it yields, with its entry, policy, callers and test:');
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private static function findingsIn(array $folders): array
    {
        $found = [];

        foreach (ArchitectureTester::findingsInFolders(PassThroughHandlerScan::class, $folders) as $findings) {
            array_push($found, ...$findings);
        }

        sort($found);

        return $found;
    }
}
