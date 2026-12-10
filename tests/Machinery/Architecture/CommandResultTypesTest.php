<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\CommandResultTypeScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * Every command declares its result type in @extends <Base>Command<TResult>, and no command or handler result holds
 * null: a result that can be missing is an Option of the value, so every caller of the bus handles its absence.
 */
#[TimeLimit(seconds: 30, reason: 'It parses every PHP file of the app and the domains.')]
final class CommandResultTypesTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/CommandResultTypes';

    public function test_an_undeclared_result_a_nullable_result_and_a_nullable_handler_are_found(): void
    {
        $found = self::faultsIn([base_path(self::FIXTURES)]);

        $this->assertSame([
            self::finding('Commands/Find/FindNoteCommand.php', 14, CommandResultTypeScan::NULLABLE_RESULT),
            self::finding('Commands/Find/FindNoteHandler.php', 12, CommandResultTypeScan::NULLABLE_HANDLER),
            self::finding('Commands/Lose/LoseNoteCommand.php', 9, CommandResultTypeScan::UNDECLARED),
        ], $found);
    }

    public function test_every_command_declares_a_result_that_holds_no_null(): void
    {
        $this->assertNoResults(self::faultsIn([app_path(), ...DomainFileReader::domainCode()]));
    }

    private static function finding(string $file, int $line, string $fault): string
    {
        return sprintf('%s/%s:%d %s', self::FIXTURES, $file, $line, $fault);
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private static function faultsIn(array $folders): array
    {
        $found = [];

        foreach (ArchitectureTester::findingsInFolders(CommandResultTypeScan::class, $folders) as $path => $faults) {
            $relative = ltrim(str_replace(base_path(), '', $path), '/');

            foreach ($faults as $fault) {
                $found[] = "{$relative}:{$fault['line']} {$fault['fault']}";
            }
        }

        sort($found);

        return $found;
    }
}
