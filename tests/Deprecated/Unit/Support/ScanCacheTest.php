<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Support;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\Architecture\Support\DeclaredName;
use Tests\Architecture\Validators\Wording\FrontendNamesValidator;
use Tests\Deprecated\Support\ScanCache\FactCache;
use Tests\Deprecated\Support\ScanCache\FileScan;
use Tests\Deprecated\Support\ScanCache\ParsedFile;
use Tests\Deprecated\Support\ScanCache\ScanCache;
use Tests\Deprecated\TestCase;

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
        $scan = new FrontendNamesValidator();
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
        $findings = ScanCache::findings(new FrontendNamesValidator(), [$path]);
        $actual = array_map(
            fn (DeclaredName $name) => [$name->name, $name->words()],
            $findings,
        );
        $this->assertSame($firstNames, $actual);
        $this->assertSame($parsed, ScanCache::parsedFiles());

        file_put_contents($path, "export const {$after} = 1;");
        $this->assertSame([[$after, ['other', 'name']]], $names());
        $this->assertSame($parsed + 1, ScanCache::parsedFiles());
    }

    public function test_a_scan_of_one_file_reuses_the_facts_a_walk_of_its_folder_kept(): void
    {
        $first = "{$this->folder}/first.php";
        $second = "{$this->folder}/second.php";
        file_put_contents($first, '<?php '.self::ONE);
        file_put_contents($second, '<?php '.self::TWO);

        ScanCache::findings($this->scan(), [$first, $second]);
        ScanCache::forget();
        $parsedBefore = ScanCache::parsedFiles();

        $this->assertSame([self::ONE], ScanCache::findings($this->scan(), [$first]));
        $this->assertSame($parsedBefore, ScanCache::parsedFiles());
    }

    public function test_a_kept_fact_holding_a_path_reads_back_in_the_asking_checkouts_folder(): void
    {
        $path = "{$this->folder}/note.php";
        file_put_contents($path, '<?php '.self::ONE);
        $pathScan = $this->pathScan();

        ScanCache::findings($pathScan, [$path]);
        ScanCache::forget();
        $parsedBefore = ScanCache::parsedFiles();

        $this->assertSame([$path], ScanCache::findings($pathScan, [$path]));
        $this->assertSame($parsedBefore, ScanCache::parsedFiles());
        $this->assertSame('tests/Deprecated/Unit/Support/ScanCacheTest.php', FactCache::checkoutPathOf(__FILE__));
    }

    /**
     * A scan whose one finding is the file's own path.
     *
     * @return FileScan<string>
     */
    private function pathScan(): FileScan
    {
        return new readonly class("{$this->key}-path") implements FileScan
        {
            public function __construct(private string $key) {}

            public function key(): string
            {
                return $this->key;
            }

            public function collect(ParsedFile $file): array
            {
                return [$file->path];
            }
        };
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

    /**
     * @return FileScan<string>
     */
    private function scanKeyed(string $key): FileScan
    {
        return new readonly class($key) implements FileScan
        {
            public function __construct(private string $key) {}

            public function key(): string
            {
                return $this->key;
            }

            public function collect(ParsedFile $file): array
            {
                return [trim(substr($file->code, strlen('<?php')))];
            }
        };
    }
}
