<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Domains\DomainRegistry;
use App\Support\Eloquent\JournalModel;
use App\Support\Reflection\Reflector;
use Tests\Architecture\Support\Baseline;
use Tests\Architecture\Support\ToolFileScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ScanCache;
use Tests\TestCase as BaseTestCase;

/**
 * The base of an architecture test that checks the whole project, so it boots every installed domain: their commands,
 * policies, listeners and morph types are all part of what it judges.
 */
abstract class TestCase extends BaseTestCase
{
    /**
     * The environment value an affected run names the changed files in, one path per line.
     */
    public const string CHANGED_FILES = 'ARCHITECTURE_CHANGED_FILES';

    /**
     * Fails on any finding; in an affected run only on the findings that name a changed file. A finding is a line of
     * a text, or an entry of a list.
     *
     * @param  string|array<array-key, mixed>  $results
     */
    protected function assertNoResults(string|array $results, string $message = ''): void
    {
        $changed = array_values(array_filter(explode("\n", (string) getenv(self::CHANGED_FILES))));

        if (is_string($results)) {
            $lines = array_filter(explode("\n", $results), fn (string $line) => self::namesAny($line, $changed));
            $this->assertSame('', $changed === [] ? $results : implode("\n", $lines), $message);

            return;
        }

        $kept = $changed === [] ? $results : array_filter(
            $results,
            fn (mixed $result, int|string $key) => self::namesAny((string) json_encode([$key, $result]), $changed),
            ARRAY_FILTER_USE_BOTH,
        );
        $this->assertSame([], $kept, $message);
    }

    /**
     * The faults a baseline file still allows.
     *
     * @param  string  $path  the file's path from the project
     * @return array<array-key, mixed>
     */
    protected static function baselineAt(string $path): array
    {
        return new Baseline($path)->remaining();
    }

    /**
     * Fails on an entry the baseline file allows more often than the last commit allowed it.
     *
     * @param  string  $path  the file's path from the project
     */
    protected function assertBaselineOnlyShrinks(string $path, string $message): void
    {
        $baseline = new Baseline($path);
        $committed = $baseline->committed();

        if ($committed->isEmpty()) {
            $this->markTestSkipped('The baseline has no committed version yet.');
        }

        $this->assertNoResults($baseline->addedSince($committed->get()), $message);
    }

    /**
     * The place each finding names, the words before its first space, so a fixture compares where a fault is found
     * and leaves its wording to the check.
     *
     * @param  list<string>  $findings
     * @return list<string>
     */
    protected static function locationsOf(array $findings): array
    {
        return array_map(fn (string $finding) => explode(' ', $finding, 2)[0], $findings);
    }

    /**
     * The faults a tools/refactoring check finds under the paths, one "path:line<TAB>fault" line each as the tool
     * prints them, read through ScanCache so only changed files are judged again.
     *
     * @param  callable-string  $judge  the tool's function that judges one file
     */
    protected static function toolFaults(string $tool, string $judge, string ...$paths): string
    {
        $findings = self::toolFindings($tool, $judge, array_values($paths));

        return self::faultLines($findings);
    }

    /**
     * Each file's tool faults as one "path:line<TAB>fault" line, as the tool prints them.
     *
     * @param  array<string, list<mixed>>  $faultsByFile
     */
    protected static function faultLines(array $faultsByFile): string
    {
        $lines = [];

        foreach ($faultsByFile as $path => $faults) {
            foreach ($faults as $fault) {
                $lines[] = "{$path}:{$fault}";
            }
        }

        return implode("\n", $lines);
    }

    /**
     * What a tools/refactoring function finds in each file under the paths, by the file's path from the project, read
     * through ScanCache; the tool stays loaded, so its judgement across files can be called next.
     *
     * @param  callable-string  $judge  the tool's function that reads one file
     * @param  list<string>  $paths
     * @param  array<array-key, mixed>  $context  what the judge needs from the other files
     * @return array<string, list<mixed>>
     */
    protected static function toolFindings(string $tool, string $judge, array $paths, array $context = []): array
    {
        $scan = ToolFileScan::of($tool, $judge, $context);

        return self::scannedFindings($scan, $paths);
    }

    /**
     * What a scan finds in each PHP file under the paths, by the file's path from the project, read through ScanCache.
     *
     * @param  list<string>  $paths
     * @return array<string, list<mixed>>
     */
    protected static function scannedFindings(ToolFileScan $scan, array $paths): array
    {
        $findings = ScanCache::findingsByFile($scan, self::phpFilesAt($paths));
        $relativePaths = array_map(self::relativePath(...), array_keys($findings));

        return array_combine($relativePaths, array_values($findings));
    }

    /**
     * Where the project's models are: every Models folder of app and the domains, and the file of the base every model
     * extends.
     *
     * @return list<string>
     */
    protected static function modelPaths(): array
    {
        $folders = [...glob(base_path('app/*/Models'), GLOB_ONLYDIR) ?: [], ...glob(base_path('domain/*/src/Models'), GLOB_ONLYDIR) ?: []];
        $base = Reflector::of(JournalModel::class)->fileName()->get();
        $paths = [...$folders, $base];

        return array_map(self::relativePath(...), $paths);
    }

    private static function relativePath(string $path): string
    {
        $prefix = base_path().'/';

        return str_starts_with($path, $prefix) ? substr($path, strlen($prefix)) : $path;
    }

    /**
     * The PHP files under the folders and the files named, relative to the project.
     *
     * @param  list<string>  $paths
     * @return list<string>
     */
    private static function phpFilesAt(array $paths): array
    {
        $absolute = array_map(base_path(...), $paths);
        $files = array_values(array_filter($absolute, is_file(...)));

        return [...$files, ...DomainFileReader::in($absolute)];
    }

    /**
     * @param  list<string>  $paths
     */
    private static function namesAny(string $result, array $paths): bool
    {
        $result = str_replace('\\/', '/', $result);

        return array_any($paths, fn (string $path) => str_contains($result, $path));
    }

    protected static function bootedDomains(): array
    {
        return DomainRegistry::installedClasses(dirname(__DIR__, 2));
    }

    /**
     * Releases the parsed files kept by each architecture test.
     */
    protected function tearDown(): void
    {
        parent::tearDown();

        ScanCache::forget();
    }
}
