<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Domains\DomainRegistry;
use App\Models\Support\JournalModel;
use App\Support\Reflection\Reflector;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\TimeLimits\TestAlarm;
use Tests\TestCase as BaseTestCase;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\Committer;
use Tools\Refactoring\PHP\Support\RefactorTool;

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
     * The faults a rule finds under the paths, one "path:line<TAB>fault" line each, read through the architecture
     * tester's one walk.
     *
     * @param  class-string<ArchitectureValidator<string>>  $validator
     */
    protected static function validatorFaults(string $validator, string ...$paths): string
    {
        return self::faultLines(self::validatorFindings($validator, array_values($paths)));
    }

    /**
     * What a rule collects from each PHP file under the paths, by the file's path from the project, read through the
     * architecture tester's one walk.
     *
     * @param  class-string<ArchitectureValidator<mixed>>  $validator
     * @param  list<string>  $paths
     * @return array<string, list<mixed>>
     */
    protected static function validatorFindings(string $validator, array $paths): array
    {
        $findings = ArchitectureTester::findingsByFile($validator, self::phpFilesAt($paths));
        $relativePaths = array_map(self::relativePath(...), array_keys($findings));

        return array_combine($relativePaths, array_values($findings));
    }

    /**
     * What the rule still finds in the files under the paths once the tool ran on them, judged as it judges the
     * project, with nothing written: a rule's test proves that the tool it names fixes what it finds.
     *
     * @param  class-string<ArchitectureValidator<mixed>>  $validator
     * @param  list<string>  $paths  folders and files relative to the project
     * @return list<mixed>
     */
    protected static function findingsAfterTool(RefactorTool $tool, string $validator, array $paths): array
    {
        $rule = new $validator();
        $absolute = array_map(base_path(...), $paths);
        $named = array_values(array_filter($absolute, is_file(...)));
        $files = [...$named, ...DomainFileReader::matching($absolute, $rule->fileNames())];
        $tree = new CodebaseTree(array_values(array_filter($files, self::isPhp(...))));
        $tool->run($tree, new Committer(false), app());
        $findings = [];

        foreach ($files as $path) {
            $code = $tree->codeOf($path);
            $findings[$path] = $rule->collect(ParsedFile::fromCode($path, $code));
        }

        return $rule->validate($findings);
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
     * Where the project's models are: every Models folder of app and the domains, and the file of the base every model
     * extends.
     *
     * @return list<string>
     */
    protected static function modelPaths(): array
    {
        $folders = [
            ...DomainFileReader::foldersMatching(base_path('app/*/Models')),
            ...DomainFileReader::domainFolders('src/Models'),
        ];
        $base = Reflector::of(JournalModel::class)->fileName()->get();
        $paths = [...$folders, $base];

        return array_map(self::relativePath(...), $paths);
    }

    private static function isPhp(string $path): bool
    {
        return str_ends_with($path, '.php');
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
     * Walks every file of the project once for every architecture rule, the first time this process prepares an
     * architecture test, so no single rule pays for the walk.
     */
    protected function setUp(): void
    {
        parent::setUp();

        // A cold cache parses the whole project once; no time limit may cut that one walk off halfway.
        if (! ArchitectureTester::hasWalked()) {
            TestAlarm::disarm();
            ArchitectureTester::walk();
        }
    }
}
