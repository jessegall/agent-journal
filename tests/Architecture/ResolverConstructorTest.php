<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\ResolverConstructorFormat;
use Tests\Architecture\Support\ResolverConstructorScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\TimeLimits\TimeLimit;
use Tools\Refactoring\PHP\Tools\ResolverConstructors;

/**
 * The constructor of a class that injects model resolvers lists them first, under a Resolvers divider, each with its attributes on one
 * line, a short name and its doc type, and its other dependencies under a Dependencies divider.
 * php tools/refactor resolver-constructors --apply writes it so.
 */
#[TimeLimit(seconds: 60, reason: 'It parses every PHP file of the app and the domains.')]
final class ResolverConstructorTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/ResolverConstructors';

    public function test_an_unformatted_constructor_is_found_and_a_formatted_one_is_not(): void
    {
        $found = ArchitectureTester::findingsInFolders(ResolverConstructorScan::class, [base_path(self::FIXTURES)]);
        $files = array_map(basename(...), array_keys(array_filter($found)));

        $this->assertSame([
            'UnformattedBindHandler.php',
            'UnformattedEmptyDividersHandler.php',
            'UnformattedIdScopeHandler.php',
            'UnformattedNoteHandler.php',
        ], $files);
    }

    public function test_a_scope_that_keeps_records_by_bound_ids_becomes_a_bind(): void
    {
        $fixture = base_path(self::FIXTURES.'/UnformattedIdScopeHandler.php');

        $formatted = ResolverConstructorFormat::formatted(ParsedFile::fromPath($fixture));

        $this->assertStringContainsString("#[Many, Bind('noteIds'), Lock]", $formatted);
        $this->assertStringNotContainsString('new IdListScope', $formatted);
    }

    public function test_a_shortened_property_behind_a_bare_bind_keeps_the_id_it_binds(): void
    {
        $fixture = base_path(self::FIXTURES.'/UnformattedBindHandler.php');

        $formatted = ResolverConstructorFormat::formatted(ParsedFile::fromPath($fixture));

        $this->assertStringContainsString("#[Bind('noteRecordId')]", $formatted);
        $this->assertMatchesRegularExpression('/NoteRecordResolver\s\$record,/', $formatted);
    }

    public function test_the_tool_leaves_the_fixtures_with_nothing_to_find(): void
    {
        $found = self::findingsAfterTool(new ResolverConstructors(), ResolverConstructorScan::class, [self::FIXTURES]);

        $this->assertSame([], $found);
    }

    public function test_every_constructor_that_injects_resolvers_is_formatted(): void
    {
        $folders = [app_path(), ...DomainFileReader::domainCode()];
        $found = ArchitectureTester::findingsInFolders(ResolverConstructorScan::class, $folders);
        $files = array_map(self::relativeOf(...), array_keys(array_filter($found)));

        $this->assertNoResults($files, 'Run php tools/refactor resolver-constructors --apply.');
    }

    private static function relativeOf(string $path): string
    {
        $root = base_path().'/';

        return str_starts_with($path, $root) ? substr($path, strlen($root)) : $path;
    }
}
