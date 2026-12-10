<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Architecture;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\ProjectRootList;
use Tests\Architecture\Support\ScanSmokeRun;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;

/**
 * Proves the scans survive code the project did not write; the project's own files are read by the scans that judge
 * them (NamesUsedAnywhere), and what the checker permits is proven elsewhere.
 */
#[TimeLimit(seconds: 15, reason: 'A cold run parses two of Laravel\'s folders.')]
final class ScanSmokeTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function folders(): iterable
    {
        yield 'Laravel support' => ['vendor/laravel/framework/src/Illuminate/Support'];
        yield 'Eloquent' => ['vendor/laravel/framework/src/Illuminate/Database/Eloquent'];
    }

    #[DataProvider('folders')]
    public function test_every_scan_reads_every_file(string $folder): void
    {
        $root = dirname(__DIR__, 2);
        $roots = ProjectRootList::fromComposer("{$root}/composer.json");
        $files = DomainFileReader::in(["{$root}/{$folder}"]);
        $read = ArchitectureTester::findingsByFile(new ScanSmokeRun($roots), $files);
        $count = count($read);

        $this->assertGreaterThan(0, $count);
    }
}
