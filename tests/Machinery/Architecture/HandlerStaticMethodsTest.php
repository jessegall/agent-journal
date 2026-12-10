<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Validators\HandlerStaticMethodsValidator;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tools\Refactoring\PHP\Tools\HandlerStaticMethods;
use Tests\Architecture\TestCase;

/**
 * A command handler, the classes it extends and every trait they use declare no static method: each is an instance
 * method called with $this->. Only a narrowing a #[Scoped] attribute names as self::method(...) stays static.
 * php tools/refactor handler-static-methods --apply rewrites them.
 */
#[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
final class HandlerStaticMethodsTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/HandlerStaticMethods';

    private const string HOW_TO_FIX = 'Make each an instance method called with $this->, '
        .'or run php tools/refactor handler-static-methods --apply:';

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
            self::faultsIn([self::FIXTURES]),
        );
    }

    public function test_the_tool_leaves_the_fixtures_with_nothing_to_find(): void
    {
        $found = self::findingsAfterTool(new HandlerStaticMethods(), HandlerStaticMethodsValidator::class, [self::FIXTURES]);

        $this->assertSame([], HandlerStaticMethodsValidator::faultsOf([$found]));
    }

    public function test_no_command_handler_or_its_traits_declare_a_static_method(): void
    {
        $found = self::faultsIn(['app', ...self::domainFolders()]);

        $this->assertNoResults($found, self::HOW_TO_FIX);
    }

    /**
     * @param  list<string>  $paths
     * @return list<string>
     */
    private static function faultsIn(array $paths): array
    {
        $facts = self::validatorFindings(HandlerStaticMethodsValidator::class, $paths);

        return HandlerStaticMethodsValidator::faultsOf($facts);
    }

    /**
     * The code folders of the domains, relative to the project.
     *
     * @return list<string>
     */
    private static function domainFolders(): array
    {
        $root = base_path().'/';

        return array_map(static fn (string $folder) => str_replace($root, '', $folder), DomainFileReader::domainCode());
    }
}
