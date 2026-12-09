<?php

declare(strict_types=1);

namespace Tests\Unit\Support;

use DeclaredName;
use FrontendNameScan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\ScanCache\ScanCache;
use Tests\TestCase;

/**
 * The scan cache reads a file again whenever its content changed, also when it was rewritten within the same second
 * at the same size, and reads an unchanged file from the cache.
 */
final class ScanCacheTest extends TestCase
{
    private const string ONE = '// one';

    private const string TWO = '// two';

    private string $folder;

    private string $key;

    protected function setUp(): void
    {
        parent::setUp();

        $this->key = 'scan-cache-test-'.Str::random(8);
        $this->folder = storage_path("framework/testing/{$this->key}");
        mkdir($this->folder, 0777, true);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(storage_path("framework/testing/scan-cache/{$this->key}"));
        File::deleteDirectory(storage_path("framework/testing/scan-cache/{$this->key}-second"));
        File::deleteDirectory($this->folder);

        parent::tearDown();
    }

    public function test_a_file_rewritten_in_the_same_second_at_the_same_size_is_read_again(): void
    {
        $path = "{$this->folder}/note.php";

        file_put_contents($path, '<?php '.self::ONE);
        $first = ScanCache::findings($this->scan(), [$path]);
        file_put_contents($path, '<?php '.self::TWO);
        $second = ScanCache::findings($this->scan(), [$path]);

        $this->assertSame([[self::ONE], [self::TWO]], [$first, $second]);
    }

    public function test_an_unchanged_file_is_not_parsed_again(): void
    {
        $path = "{$this->folder}/note.php";
        file_put_contents($path, '<?php '.self::ONE);
        ScanCache::findings($this->scan(), [$path]);
        $parsedBefore = ScanCache::parsedFiles();

        $this->assertSame([self::ONE], ScanCache::findings($this->scan(), [$path]));
        $this->assertSame($parsedBefore, ScanCache::parsedFiles());
    }

    public function test_two_scans_walked_together_read_and_judge_each_file_once(): void
    {
        $path = "{$this->folder}/note.php";
        file_put_contents($path, '<?php '.self::ONE);
        $parsedBefore = ScanCache::parsedFiles();
        $second = $this->scanKeyed("{$this->key}-second");

        $byScan = ScanCache::walk([$this->scan(), $second], [$path]);

        $this->assertSame([[$path => [self::ONE]], [$path => [self::ONE]]], $byScan);
        $this->assertSame($parsedBefore + 1, ScanCache::parsedFiles());
    }

    public function test_frontend_names_are_cached_until_the_file_changes(): void
    {
        require_once base_path('tools/refactoring/project-names.php');
        $scan = FrontendNameScan::forRoot(base_path());
        $path = "{$this->folder}/note.ts";
        $before = 'firstName';
        $after = 'otherName';
        $names = fn () => array_map(
            fn (DeclaredName $name) => [$name->name, $name->words()],
            ScanCache::findings($scan, [$path]),
        );

        file_put_contents($path, "export const {$before} = 1;");
        $firstNames = $names();
        $this->assertSame([[$before, ['first', 'name']]], $firstNames);
        $parsed = ScanCache::parsedFiles();

        ScanCache::forget();
        $this->assertSame($firstNames, array_map(
            fn (DeclaredName $name) => [$name->name, $name->words()],
            ScanCache::findings(FrontendNameScan::forRoot(base_path()), [$path]),
        ));
        $this->assertSame($parsed, ScanCache::parsedFiles());

        file_put_contents($path, "export const {$after} = 1;");
        $this->assertSame([[$after, ['other', 'name']]], $names());
        $this->assertSame($parsed + 1, ScanCache::parsedFiles());
    }

    public function test_a_scan_of_one_folder_reuses_its_folders_results(): void
    {
        $first = "{$this->folder}/first.php";
        $second = "{$this->folder}/second.php";
        file_put_contents($first, '<?php '.self::ONE);
        file_put_contents($second, '<?php '.self::TWO);

        ScanCache::findings($this->scan(), [$first, $second]);
        ScanCache::forget();
        $parsedBefore = ScanCache::parsedFiles();

        $entries = glob(storage_path("framework/testing/scan-cache/{$this->key}/*/*"));

        $this->assertIsArray($entries);
        $this->assertCount(1, $entries);
        $this->assertSame([self::ONE], ScanCache::findings($this->scan(), [$first]));
        $this->assertSame($parsedBefore, ScanCache::parsedFiles());
    }

    public function test_a_scan_removes_the_files_its_older_code_wrote(): void
    {
        $path = "{$this->folder}/note.php";
        file_put_contents($path, '<?php '.self::ONE);
        $older = storage_path("framework/testing/scan-cache/{$this->key}/000000000000/000000000000.cache");
        File::ensureDirectoryExists(dirname($older));
        file_put_contents($older, serialize([]));

        ScanCache::findings($this->scan(), [$path]);

        $this->assertFileDoesNotExist($older);
        $this->assertCount(1, glob(storage_path("framework/testing/scan-cache/{$this->key}/*/*")) ?: []);
    }

    /**
     * A scan whose one finding is the file's code after its opening tag.
     *
     * @return FileScan<string>
     */
    private function scan(): FileScan
    {
        return $this->scanKeyed($this->key);
    }

    private function scanKeyed(string $key): FileScan
    {
        return new readonly class($key) implements FileScan
        {
            public function __construct(private string $key) {}

            public function key(): string
            {
                return $this->key;
            }

            public function resultsIn(ParsedFile $file): array
            {
                return [trim(substr($file->code, strlen('<?php')))];
            }
        };
    }
}
