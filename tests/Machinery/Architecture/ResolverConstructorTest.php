<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Support\ResolverConstructorFormat;
use Tests\Architecture\TestCase;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * The constructor of a class that injects model resolvers lists them first, under a Resolvers divider, each with its attributes on one
 * line, a short name and its doc type, and its other dependencies under a Dependencies divider.
 * php tools/refactor resolver-constructors --apply writes it so.
 */
#[TimeLimit(seconds: 60, reason: 'It parses every PHP file of the app and the domains.')]
final class ResolverConstructorTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/ResolverConstructors';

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

    private static function relativeOf(string $path): string
    {
        $root = base_path().'/';

        return str_starts_with($path, $root) ? substr($path, strlen($root)) : $path;
    }
}
