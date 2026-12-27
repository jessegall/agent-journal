<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Scripts;

use Illuminate\Process\ProcessResult;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The script that prints one file of a snapshot, for real on a temporary folder: it never leaves the folder.
 */
#[TestSubject('domain/Plugins/resources/file/read.sh')]
final class ReadSnapshotFileScriptTest extends EngineTestCase
{
    private const string SCRIPT = 'domain/Plugins/resources/file/read.sh';

    private string $root;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->root = sys_get_temp_dir().'/snapshot-file-'.Str::random(8);

        File::ensureDirectoryExists("{$this->root}/kept/src");

        File::put("{$this->root}/kept/src/With space.php", "<?php\n");
        File::put("{$this->root}/kept/large.php", str_repeat('x', 100));
        File::put("{$this->root}/outside.php", 'outside');

        symlink("{$this->root}/outside.php", "{$this->root}/kept/link.php");
        symlink($this->root, "{$this->root}/kept/up");
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        File::deleteDirectory($this->root);

        parent::tearDown();
    }

    public function test_a_file_of_the_folder_is_printed_as_base64(): void
    {
        $result = $this->read('src/With space.php');

        $this->assertSame(0, $result->exitCode());
        $this->assertSame("<?php\n", base64_decode($result->output(), true));
    }

    #[DataProvider('refusedPaths')]
    public function test_a_path_that_leads_out_of_the_folder_a_link_and_a_large_file_print_nothing(string $path): void
    {
        $result = $this->read($path);

        $this->assertSame(1, $result->exitCode());
        $this->assertSame('', $result->output());
    }

    public function test_of_several_paths_each_gives_a_line_and_one_it_may_not_print_an_empty_one(): void
    {
        $paths = ['src/With space.php', ...array_column(iterator_to_array(self::refusedPaths()), 0)];

        $result = Process::env([
            'FOLDER' => "{$this->root}/kept",
            'FILES' => implode("\n", $paths),
            'MAX_BYTES' => '50',
        ])->run(['sh', base_path(self::SCRIPT)]);

        $this->assertTrue($result->successful(), $result->errorOutput());
        $this->assertSame(base64_encode("<?php\n").str_repeat("\n", count($paths)), $result->output());
    }

    /**
     * Paths the script may not print.
     *
     * @return iterable<string, array{string}>
     */
    public static function refusedPaths(): iterable
    {
        yield 'above the folder' => ['../outside.php'];
        yield 'above it on the way' => ['src/../../outside.php'];
        yield 'a link' => ['link.php'];
        yield 'behind a link' => ['up/outside.php'];
        yield 'an absolute path' => ['/etc/passwd'];
        yield 'a folder' => ['src'];
        yield 'nothing there' => ['gone.php'];
        yield 'too large' => ['large.php'];
    }

    /**
     * Runs the script on the path.
     */
    private function read(string $path): ProcessResult
    {
        return Process::env([
            'FOLDER' => "{$this->root}/kept",
            'FILE' => $path,
            'MAX_BYTES' => '50',
        ])->run(['sh', base_path(self::SCRIPT)]);
    }
}
