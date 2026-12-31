<?php

declare(strict_types=1);

namespace Tests\Engine\AffectedTests;

use Closure;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use Override;
use ReflectionClass;
use Tests\Support\AffectedTests\CodeScan;
use Tests\Support\AffectedTests\FileSummary;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\ScanCache\FactCache;
use Tests\Support\ScanCache\ScanCache;

/**
 * The code is read once: a run after it parses only the files that changed, and a scan of another version reads all anew.
 */
#[TestSubject(CodeScan::class)]
final class CodeScanTest extends EngineTestCase
{
    /**
     * A folder with the two files the scan reads.
     */
    private string $folder;

    private Filesystem $files;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->files = new Filesystem();
        $this->folder = sys_get_temp_dir().'/code-scan-'.Str::lower((string) Str::ulid());

        $this->files->ensureDirectoryExists($this->folder);
        $this->write('Greeting', 'Greeting');
        $this->write('Farewell', 'Farewell');
    }

    #[Override]
    protected function tearDown(): void
    {
        $this->files->deleteDirectory($this->folder);

        parent::tearDown();
    }

    public function test_an_unchanged_file_is_not_parsed_again(): void
    {
        $this->withEmptyStore(function (): void {
            $this->assertSame(2, $this->parsesBy('one'));
            $this->assertSame(0, $this->parsesBy('one'));
        });
    }

    public function test_only_the_changed_file_is_parsed_again_and_its_facts_are_new(): void
    {
        $this->withEmptyStore(function (): void {
            $this->parsesBy('one');
            $this->write('Greeting', 'Welcome');

            $this->assertSame(1, $this->parsesBy('one'));
            $this->assertSame(['Farewell', 'Welcome'], $this->declaredClasses());
        });
    }

    public function test_a_renamed_file_is_parsed_again(): void
    {
        $this->withEmptyStore(function (): void {
            $this->parsesBy('one');
            $this->files->move("{$this->folder}/Greeting.php", "{$this->folder}/Welcome.php");

            $this->assertSame(1, $this->parsesBy('one'));
        });
    }

    public function test_another_version_of_the_parser_reads_every_file_again(): void
    {
        $this->withEmptyStore(function (): void {
            $this->parsesBy('one');

            $this->assertSame(2, $this->parsesBy('two'));
        });
    }

    public function test_the_code_of_the_facts_is_part_of_the_version_of_the_scan(): void
    {
        $file = (string) new ReflectionClass(FileSummary::class)->getFileName();

        $this->assertContains($file, new CodeScan('one')->codeFiles());
    }

    /**
     * How many files a new run parses with these versions of the packages.
     */
    private function parsesBy(string $packages): int
    {
        ScanCache::forget();

        $before = ScanCache::parsedFiles();

        ScanCache::findingsByFile(new CodeScan($packages), $this->paths());

        return ScanCache::parsedFiles() - $before;
    }

    /**
     * @return list<string>
     */
    private function declaredClasses(): array
    {
        $found = ScanCache::findingsByFile(new CodeScan('one'), $this->paths());

        return array_merge(...array_map(static fn (array $summaries): array => $summaries[0]->declares, array_values($found)));
    }

    /**
     * @return list<string>
     */
    private function paths(): array
    {
        return $this->files->glob("{$this->folder}/*.php");
    }

    private function write(string $file, string $class): void
    {
        $this->files->put("{$this->folder}/{$file}.php", "<?php final class {$class} {}");
    }

    /**
     * Does the work with no facts kept, and lets go of the files it read.
     *
     * @param  Closure(): void  $work
     */
    private function withEmptyStore(Closure $work): void
    {
        FactCache::inEmptyMemory($work);
        ScanCache::forget();
    }
}
