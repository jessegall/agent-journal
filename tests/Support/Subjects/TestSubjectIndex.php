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
final readonly class TestSubjectIndex
{
    private const string CACHE = 'storage/framework/testing/scan-cache/test-subjects-v2.json';

    public function __construct(private string $root) {}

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
                $next[$relative] = ['stamp' => $stamp, 'classes' => $classes];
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
     * @return array<string, list<TestClass>>
     */
    public function extensionClasses(): array
    {
        $results = [];
        $folder = $this->root.'/tests';
        $reader = new TestClassReader(new ParserFactory()->createForNewestSupportedVersion());

        if (! is_dir($folder)) {
            return [];
        }

        $entries = new RecursiveDirectoryIterator($folder, RecursiveDirectoryIterator::SKIP_DOTS);
        $open = new RecursiveCallbackFilterIterator($entries, self::isTestSource(...));

        foreach (new RecursiveIteratorIterator($open) as $file) {
            $path = $file->getPathname();
            $relative = substr($path, strlen($this->root) + 1);
            $results[$relative] = $reader->in($path);
        }

        return $results;
    }

    /**
     * The last index, empty when there is no usable cache.
     *
     * @return array<string, IndexEntry>
     */
    private static function cached(Filesystem $files, string $path): array
    {
        if (! $files->isFile($path)) {
            return [];
        }

        $cached = json_decode($files->get($path), true);

        return is_array($cached) ? $cached : [];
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

        foreach ([$tests, ...$domains] as $folder) {
            $entries = new RecursiveDirectoryIterator($folder, RecursiveDirectoryIterator::SKIP_DOTS);
            $open = new RecursiveCallbackFilterIterator($entries, self::isTestSource(...));

            foreach (new RecursiveIteratorIterator($open) as $file) {
                $relative = substr($file->getPathname(), strlen($this->root) + 1);

                yield $relative => $file;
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
