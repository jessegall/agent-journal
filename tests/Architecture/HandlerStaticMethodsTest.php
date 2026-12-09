<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\HandlerStaticMethodScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * A command handler, the classes it extends and every trait they use declare no static method: each is an instance
 * method called with $this->. Only a narrowing a #[Scoped] attribute names as self::method(...) stays static.
 * php tools/refactoring/handler-static-methods.php --apply app domain rewrites them.
 */
#[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
final class HandlerStaticMethodsTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/HandlerStaticMethods';

    public function test_a_static_method_of_a_handler_its_base_or_its_traits_is_found(): void
    {
        $prefix = 'Tests\\Fixtures\\HandlerStaticMethods\\';

        $this->assertSame(
            [
                "{$prefix}ArchiveNoteHandler::isArchivable",
                "{$prefix}NoteCommandHandler::noteKeyOf",
                "{$prefix}ResolvesNotes::notesOf",
                "{$prefix}ValidatesNotes::isChecked",
            ],
            self::findingsIn([base_path(self::FIXTURES)]),
        );
    }

    public function test_no_command_handler_or_its_traits_declare_a_static_method(): void
    {
        $found = self::findingsIn([app_path(), ...DomainFileReader::domainCode()]);

        $this->assertNoResults($found, 'Make each an instance method called with $this->, or run tools/refactoring/handler-static-methods.php --apply:');
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private static function findingsIn(array $folders): array
    {
        $facts = [];

        foreach (ArchitectureTester::findingsInFolders(HandlerStaticMethodScan::class, $folders) as $fileFacts) {
            array_push($facts, ...$fileFacts);
        }

        return HandlerStaticMethodScan::findingsAmong($facts);
    }
}
