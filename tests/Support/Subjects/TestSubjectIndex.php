<?php

declare(strict_types=1);

namespace Tests\Support\Subjects;

use Generator;
use Illuminate\Filesystem\Filesystem;
use PhpParser\ParserFactory;
use RecursiveCallbackFilterIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use SplFileInfo;
use Tests\Support\ScanCache\DomainFileReader;

/**
 * Keeps the declarations of the project's test files between runs.
 *
 * @phpstan-import-type TestClass from TestClassReader
 *
 * @phpstan-type IndexEntry array{stamp: string, classes: list<TestClass>}
 */
final class TestSubjectIndex
{
    private const string CACHE = 'storage/framework/testing/scan-cache/test-subjects-v3.json';

    /**
     * @var array<string, list<TestClass>>
     */
    private array $declarations = [];

    /**
     * @var array<string, array<string, list<TestClass>>>
     */
    private array $folders = [];

    private readonly TestClassReader $reader;

    public function __construct(private readonly string $root)
    {
        $this->reader = new TestClassReader(new ParserFactory()->createForNewestSupportedVersion());
    }

    /**
     * The declarations of one file in this run.
     *
     * @param  string  $path
     * @return list<TestClass>
     */
    public function declarationsAt(string $path): array
    {
        return $this->declarations[$path] ??= $this->reader->in($path);
    }

    /**
     * The current test declarations by project-relative file path, including abstract test bases.
     *
     * @return array<string, list<TestClass>>
     */
    public function classes(): array
    {
        $files = new Filesystem();
        $cache = $this->root.'/'.self::CACHE;
        $previous = self::cached($files, $cache);
        $next = [];
        $result = [];
        $startedAt = time();
        $reader = new TestClassReader(new ParserFactory()->createForNewestSupportedVersion());

        foreach ($this->testFiles() as $relative => $file) {
            $modified = $file->getMTime();
            $changed = $file->getCTime();
            $stamp = "{$file->getInode()}:{$file->getSize()}:{$modified}:{$changed}";
            $known = $previous[$relative] ?? null;
            $canCache = $modified < $startedAt && $changed < $startedAt;

            $classes = $canCache && $known !== null && $known['stamp'] === $stamp
                ? $known['classes']
                : $reader->in($file->getPathname());

            $result[$relative] = $classes;

            if ($canCache) {
                $next[$relative] = [
                    'stamp' => $stamp,
                    'classes' => $classes,
                ];
            }
        }

        if ($next !== $previous) {
            $files->ensureDirectoryExists(dirname($cache));

            $files->replace($cache, json_encode($next, JSON_THROW_ON_ERROR));
        }

        return $result;
    }

    /**
     * The declarations of one extension's tests by their package-relative paths.
     *
     * @return array<string, list<TestClass>>
     */
    public function extensionClasses(): array
    {
        // A package of one domain has no domain/ folder, so none of these may be there.
        $domains = glob($this->root.'/domain/*/tests', GLOB_ONLYDIR) ?: [];

        return $this->classesIn([$this->root.'/tests', ...$domains]);
    }

    /**
     * The declarations in the folders where a second test of a selected subject can stand.
     *
     * @param  list<string>  $folders
     * @return array<string, list<TestClass>>
     */
    public function classesIn(array $folders): array
    {
        $results = [];

        foreach (array_unique($folders) as $folder) {
            $results += $this->folders[$folder] ??= $this->readFolder($folder);
        }

        return $results;
    }

    /**
     * The test declarations in one folder, keyed by their project-relative paths.
     *
     * @param  string  $folder
     * @return array<string, list<TestClass>>
     */
    private function readFolder(string $folder): array
    {
        $declarations = [];

        foreach ($this->testFilesIn([$folder]) as $relative => $file) {
            $declarations[$relative] = $this->declarationsAt($file->getPathname());
        }

        return $declarations;
    }

    /**
     * The last index, empty when there is no usable cache.
     *
     * @param  Filesystem  $files
     * @param  string  $path
     * @return array<string, IndexEntry>
     */
    private static function cached(Filesystem $files, string $path): array
    {
        if (! $files->isFile($path)) {
            return [];
        }

        $cached = json_decode($files->get($path), true);

        if (is_array($cached)) {
            return $cached;
        }

        return [];
    }

    /**
     * The PHP files under the project's test folders, apart from fixtures and test runner scripts.
     *
     * @return Generator<string, SplFileInfo>
     */
    private function testFiles(): iterable
    {
        $tests = $this->root.'/tests';

        if (! is_dir($tests)) {
            throw new RuntimeException("The test folder {$tests} does not exist.");
        }

        $domains = DomainFileReader::foldersMatching($this->root.'/domain/*/tests');
        $core = DomainFileReader::foldersMatching($this->root.'/domain/Core/*/tests');

        return $this->testFilesIn([$tests, ...$domains, ...$core]);
    }

    /**
     * The PHP declarations under the named folders, each file once.
     *
     * @param  list<string>  $folders
     * @return Generator<string, SplFileInfo>
     */
    private function testFilesIn(array $folders): iterable
    {
        $seen = [];

        foreach (array_unique($folders) as $folder) {
            if (! is_dir($folder)) {
                continue;
            }

            $entries = new RecursiveDirectoryIterator($folder, RecursiveDirectoryIterator::SKIP_DOTS);
            $open = new RecursiveCallbackFilterIterator($entries, self::isTestSource(...));

            foreach (new RecursiveIteratorIterator($open) as $file) {
                $relative = substr($file->getPathname(), strlen($this->root) + 1);

                if (! isset($seen[$relative])) {
                    $seen[$relative] = true;

                    yield $relative => $file;
                }
            }
        }
    }

    /**
     * Whether an entry leads to a test declaration.
     */
    private static function isTestSource(SplFileInfo $file): bool
    {
        if ($file->isLink()) {
            return false;
        }

        if ($file->isDir()) {
            return ! in_array($file->getFilename(), ['Fixtures', 'bin'], true);
        }

        return $file->getExtension() === 'php';
    }
}
