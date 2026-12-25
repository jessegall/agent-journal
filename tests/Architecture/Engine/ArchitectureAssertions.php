<?php

declare(strict_types=1);

namespace Tests\Architecture\Engine;

use Tests\Architecture\Engine\Exceptions\ChangedFilesMissing;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\FolderFileIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\Committer;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * What an architecture test asserts with and reads through: the architecture test base and the tests a validator
 * holds share it.
 */
trait ArchitectureAssertions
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
     * @param  string  $message
     */
    protected function assertNoResults(string|array $results, string $message = ''): void
    {
        $changed = self::changedFiles();

        if (is_string($results)) {
            $lines = array_filter(explode("\n", $results), self::namesAny(?, $changed));

            $this->assertSame('', $changed === [] ? $results : implode("\n", $lines), $message);

            return;
        }

        $this->assertSame([], self::resultsNaming($results, $changed), $message);
    }

    /**
     * The files an affected run names as changed, by their path in the project; none in any other run. Names that fit no
     * file at all are refused: every rule would pass without judging anything.
     *
     * @return list<string>
     *
     * @throws ChangedFilesMissing
     */
    protected static function changedFiles(): array
    {
        return self::namedFilesOf((string) getenv(self::CHANGED_FILES));
    }

    /**
     * The files a text names, one after the other with a space or a new line between them.
     *
     * @param  string  $text
     * @return list<string>
     *
     * @throws ChangedFilesMissing
     */
    protected static function namedFilesOf(string $text): array
    {
        $names = preg_split('/\s+/', $text, flags: PREG_SPLIT_NO_EMPTY) ?: [];

        if ($names === [] || array_any($names, static fn (string $name): bool => is_file(base_path($name)))) {
            return $names;
        }

        throw ChangedFilesMissing::named($names);
    }

    /**
     * The results that name one of the changed files, or every result when no file is named as changed.
     *
     * @param  array<array-key, mixed>  $results
     * @param  list<string>  $changed
     * @return array<array-key, mixed>
     */
    protected static function resultsNaming(array $results, array $changed): array
    {
        if ($changed === []) {
            return $results;
        }

        return array_filter(
            $results,
            static fn (mixed $result, int|string $key): bool => self::namesAny(
                (string) json_encode([$key, $result]),
                $changed,
            ),
            ARRAY_FILTER_USE_BOTH,
        );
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
     * @param  class-string<CodeValidator<string>>  $validator
     * @param  string  ...$paths
     * @return string
     */
    protected static function validatorFaults(string $validator, string ...$paths): string
    {
        return self::faultLines(self::validatorFindings($validator, array_values($paths)));
    }

    /**
     * What a rule collects from each PHP file under the paths, by the file's path from the project, read through the
     * architecture tester's one walk.
     *
     * @param  class-string<CodeValidator<mixed>>  $validator
     * @param  list<string>  $paths
     * @return array<string, list<mixed>>
     */
    protected static function validatorFindings(string $validator, array $paths): array
    {
        $findings = CodeValidatorRegistry::findingsByFile($validator, self::phpFilesAt($paths));
        $relativePaths = array_map(self::relativePath(...), array_keys($findings));

        return array_combine($relativePaths, array_values($findings));
    }

    /**
     * What the rule still finds in the files under the paths once the tool ran on them, judged as it judges the
     * project, with nothing written: a rule's test proves that the tool it names fixes what it finds.
     *
     * @template TFinding
     *
     * @param  RefactorTool  $tool
     * @param  class-string<CodeValidator<TFinding>>  $validator
     * @param  list<string>  $paths  folders and files relative to the project
     * @return list<TFinding>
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
            $findings[$path] = $rule->collect(self::fileAfterTool($path, $tree->codeOf($path)->getOrElse('')));
        }

        return $rule->validate($findings);
    }

    /**
     * The file as the tool left it: the file itself when the tool changed nothing in it, else its changed code.
     */
    private static function fileAfterTool(string $path, string $code): ParsedFile
    {
        $file = ParsedFile::fromPath($path);

        if ($code === $file->code) {
            return $file;
        }

        return ParsedFile::fromChangedCode($path, $code);
    }

    /**
     * Fails on any file's finding, keeping an affected run to the findings of the changed files.
     *
     * @param  array<string, list<mixed>>  $byFile
     */
    protected function assertNoFindings(array $byFile): void
    {
        $this->assertNoResults(self::faultLines($byFile));
    }

    /**
     * Each file's tool faults as one "path:line<TAB>fault" line, as the tool prints them.
     *
     * @param  array<string, list<mixed>>  $faultsByFile
     * @return string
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
        return array_map(self::relativePath(...), [
            base_path('app/Models'),
            ...DomainFileReader::domainFolders('src/Models'),
        ]);
    }

    /**
     * @param  string  $path
     * @return bool
     */
    private static function isPhp(string $path): bool
    {
        return str_ends_with($path, '.php');
    }

    /**
     * @param  string  $path
     * @return string
     */
    private static function relativePath(string $path): string
    {
        $prefix = base_path().'/';

        if (str_starts_with($path, $prefix)) {
            return substr($path, strlen($prefix));
        }

        return $path;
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

        return [...$files, ...FolderFileIndex::phpFilesIn($absolute)];
    }

    /**
     * @param  string  $result
     * @param  list<string>  $paths
     * @return bool
     */
    private static function namesAny(string $result, array $paths): bool
    {
        $result = str_replace('\\/', '/', $result);

        return array_any($paths, self::isNamedIn($result, ?));
    }

    /**
     * Whether the text names the file, by its path or, as some rules name a class, by the name of the file.
     */
    private static function isNamedIn(string $text, string $path): bool
    {
        $name = preg_quote(pathinfo($path, PATHINFO_FILENAME), '/');

        return str_contains($text, $path) || preg_match("/\\b{$name}\\b/", $text) === 1;
    }
}
