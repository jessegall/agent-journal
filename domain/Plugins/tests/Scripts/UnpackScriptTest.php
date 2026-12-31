<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Scripts;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The script that unpacks what a machine sent, for real on archives in a temporary folder.
 */
#[TestSubject('domain/Plugins/resources/received/unpack.sh')]
final class UnpackScriptTest extends EngineTestCase
{
    private string $root;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->root = sys_get_temp_dir().'/unpack-'.Str::random(8);

        File::ensureDirectoryExists("{$this->root}/sent/files/src");

        File::put("{$this->root}/sent/files/src/one.php", 'one');
        File::put("{$this->root}/outside", 'outside');

        $this->writeReport('one');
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

    public function test_the_files_of_the_report_are_unpacked_and_the_report_is_printed(): void
    {
        $this->pack('tar -czf ../sent.tar.gz report files');

        $this->assertSame(File::get("{$this->root}/sent/report"), $this->unpack());
        $this->assertSame('one', File::get("{$this->root}/copy/src/one.php"));
    }

    public function test_a_folder_whose_settings_git_ignores_arrives_whole(): void
    {
        $checkout = "{$this->root}/checkout";

        File::ensureDirectoryExists("{$checkout}/.line-counter");

        File::put("{$checkout}/one.php", 'one');
        File::put("{$checkout}/.line-counter/config.json", '{"paths": ["app"]}');
        File::put("{$checkout}/.line-counter/.gitignore", "*\n!.gitignore\n");

        File::deleteDirectory("{$this->root}/sent/files", preserve: true);

        Process::path($checkout)->run(['git', 'init', '-q'])->throw();

        $report = Process::env([
            'FOLDER' => $checkout,
            'TARGET' => "{$this->root}/sent/files",
            'SETTINGS_FILE' => '.line-counter/config.json',
        ])->run(['sh', base_path('domain/Plugins/resources/snapshot/capture.sh')])->throw()->output();

        File::put("{$this->root}/sent/report", $report);

        $this->pack('tar -czf ../sent.tar.gz report files');

        $this->assertSame($report, $this->unpack());
        $this->assertStringContainsString("result\tcaptured\n", $report);
        $this->assertSame('{"paths": ["app"]}', File::get("{$this->root}/copy/.line-counter/config.json"));
    }

    public function test_a_copy_that_could_not_be_made_gives_its_own_result(): void
    {
        File::put("{$this->root}/sent/report", "result\tunsupported-source\n");

        File::deleteDirectory("{$this->root}/sent/files/src");

        $this->pack('tar -czf ../sent.tar.gz report files');

        $this->assertSame("result\tunsupported-source\n", $this->unpack());
    }

    /**
     * An archive the journal does not trust: how it is made in the folder that is sent.
     *
     * @return array<string, array{string}>
     */
    public static function untrusted(): array
    {
        return [
            'link out of the folder' => ['ln -s ../../../outside files/link && tar -czf ../sent.tar.gz report files'],
            'hard link' => ['ln files/src/one.php files/again && tar -czf ../sent.tar.gz report files'],
            'path with ..' => ['tar -P -czf ../sent.tar.gz report files files/../../outside'],
            'full path' => ['tar -P -czf ../sent.tar.gz report files "$PWD/../outside"'],
            'file the report does not name' => ['echo x > files/extra && tar -czf ../sent.tar.gz report files'],
            'file with other bytes' => ['echo x > files/src/one.php && tar -czf ../sent.tar.gz report files'],
            'no report' => ['tar -czf ../sent.tar.gz files'],
            'no archive' => ['echo text > ../sent.tar.gz'],
        ];
    }

    #[DataProvider('untrusted')]
    public function test_an_archive_that_is_not_plain_or_not_as_reported_leaves_nothing(string $command): void
    {
        $this->pack($command);

        $this->assertStringStartsWith("result\tunavailable\t", $this->unpack());
        $this->assertSame([], File::allFiles("{$this->root}/copy", true));
    }

    public function test_the_files_are_laid_over_a_base_copy_which_stays_as_it_was(): void
    {
        File::ensureDirectoryExists("{$this->root}/base/src");

        File::put("{$this->root}/base/src/one.php", 'old');
        File::put("{$this->root}/base/src/same.php", 'same');
        File::put("{$this->root}/base/src/gone.php", 'gone');

        File::append("{$this->root}/sent/report", "removed\tsrc/gone.php\nremoved\t../outside\n");

        $this->pack('tar -czf ../sent.tar.gz report files');

        $this->unpack(['BASE' => "{$this->root}/base"]);

        $this->assertSame('one', File::get("{$this->root}/copy/src/one.php"));
        $this->assertSame('same', File::get("{$this->root}/copy/src/same.php"));
        $this->assertFileDoesNotExist("{$this->root}/copy/src/gone.php");
        $this->assertSame('old', File::get("{$this->root}/base/src/one.php"));
        $this->assertSame('gone', File::get("{$this->root}/base/src/gone.php"));
        $this->assertFileExists("{$this->root}/outside");
    }

    public function test_more_than_the_limit_once_unpacked_leaves_nothing(): void
    {
        $bytes = str_repeat('x', 65536);

        File::put("{$this->root}/sent/files/src/one.php", $bytes);

        $this->writeReport($bytes);
        $this->pack('tar -czf ../sent.tar.gz report files');

        $this->assertLessThan(4096, File::size("{$this->root}/sent.tar.gz"));
        $this->assertStringStartsWith("result\tunavailable\t", $this->unpack(['MAX_BYTES' => '32768']));
        $this->assertSame([], File::allFiles("{$this->root}/copy", true));
    }

    /**
     * Writes the report of a copy whose one file has the bytes.
     */
    private function writeReport(string $bytes): void
    {
        $file = "file\t".hash('sha256', $bytes)."\t".strlen($bytes)."\tsrc/one.php";

        File::put("{$this->root}/sent/report", "head\tabc\n{$file}\nresult\tcaptured\n");
    }

    /**
     * Makes the archive with the command, run in the folder that is sent.
     */
    private function pack(string $command): void
    {
        Process::path("{$this->root}/sent")->run(['sh', '-c', $command])->throw();
    }

    /**
     * What the script printed for the archive.
     *
     * @param  array<string, string>  $settings
     * @return string
     */
    private function unpack(array $settings = []): string
    {
        return Process::env([
            'ARCHIVE' => "{$this->root}/sent.tar.gz",
            'TARGET' => "{$this->root}/copy",
            ...$settings,
        ])->run(['sh', base_path('domain/Plugins/resources/received/unpack.sh')])->throw()->output();
    }
}
