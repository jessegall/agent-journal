<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;
use SimpleXMLElement;
use Tests\Support\ScanCache\DomainFileReader;

/**
 * Every package's Unit, Machinery and entry tests (Commands, States, Routes, Mcp, Middleware, Reads) sit in a suite of
 * phpunit.xml, so the full run reaches a new package's tests without anyone editing the file.
 */
final class PackageTestSuitesTest extends TestCase
{
    public function test_every_package_test_folder_is_in_a_suite(): void
    {
        $root = dirname(__DIR__, 2);
        $configuration = new SimpleXMLElement((string) file_get_contents($root.'/phpunit.xml'));
        $covered = [];

        foreach ($configuration->xpath('//testsuites/testsuite/directory') ?: [] as $folder) {
            $covered = [...$covered, ...(DomainFileReader::foldersMatching($root.'/'.$folder))];
        }

        $folders = [];

        foreach (['Unit', 'Machinery', 'Commands', 'States', 'Routes', 'Mcp', 'Middleware', 'Reads'] as $type) {
            $folders = [...$folders, ...(DomainFileReader::foldersMatching($root."/domain/*/tests/{$type}"))];
        }

        $this->assertNotSame([], $folders);
        $this->assertSame([], array_values(array_diff($folders, $covered)));
    }
}
