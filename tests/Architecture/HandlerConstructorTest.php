<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\HandlerConstructorScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * A command handler's constructor lists its resolvers first, under a Resolvers divider, each with its attributes on one
 * line, a short name and its doc type, and its other dependencies under a Dependencies divider.
 * php tools/refactoring/handler-constructors.php --apply writes it so.
 */
#[TimeLimit(seconds: 60, reason: 'It parses every PHP file of the app and the domains.')]
final class HandlerConstructorTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/HandlerConstructors';

    public function test_an_unformatted_constructor_is_found_and_a_formatted_one_is_not(): void
    {
        $found = ScanCache::findingsInFolders(new HandlerConstructorScan(), [base_path(self::FIXTURES)]);
        $files = array_map(basename(...), array_keys(array_filter($found)));

        $this->assertSame(['UnformattedNoteHandler.php'], $files);
    }

    public function test_every_handler_constructor_is_formatted(): void
    {
        $folders = [app_path(), ...DomainFileReader::domainCode()];
        $found = ScanCache::findingsInFolders(new HandlerConstructorScan(), $folders);
        $files = array_map(self::relativeOf(...), array_keys(array_filter($found)));

        $this->assertNoResults($files, 'Run php tools/refactoring/handler-constructors.php --apply.');
    }

    private static function relativeOf(string $path): string
    {
        $root = base_path().'/';

        return str_starts_with($path, $root) ? substr($path, strlen($root)) : $path;
    }
}
