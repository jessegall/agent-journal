<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Files\JournalFilesystem;
use App\Engine\Options\Option;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(JournalFilesystem::class)]
final class JournalFilesystemTest extends EngineTestCase
{
    public function test_only_the_last_bytes_of_a_file_are_read(): void
    {
        $this->assertSame('6789', $this->read('0123456789', 4)->get());
        $this->assertSame('0123456789', $this->read('0123456789', 100)->get());
        $this->assertTrue($this->read('', 4)->isEmpty());
    }

    public function test_a_character_cut_in_half_at_the_start_is_left_out(): void
    {
        $this->assertSame('bc', $this->read("a\u{00E9}bc", 3)->get());
    }

    public function test_a_file_that_is_not_there_reads_as_none(): void
    {
        $this->assertTrue($this->app->make(JournalFilesystem::class)->textEndIn('/nowhere', 'at-all.log', 4)->isEmpty());
    }

    public function test_the_time_a_file_was_written_is_known_unless_it_is_empty_or_gone(): void
    {
        $folder = $this->folder();
        $files = $this->app->make(JournalFilesystem::class);

        File::put("{$folder}/empty.log", '');
        File::put("{$folder}/printed.log", 'printed');
        touch("{$folder}/printed.log", 1_700_000_000);

        $this->assertSame(1_700_000_000, $files->writtenAtIn($folder, 'printed.log')->get());
        $this->assertTrue($files->writtenAtIn($folder, 'empty.log')->isEmpty());
        $this->assertTrue($files->writtenAtIn($folder, 'gone.log')->isEmpty());
    }

    public function test_a_link_out_of_the_folder_reads_as_none(): void
    {
        $folder = $this->folder();
        $elsewhere = $this->folder();

        File::put("{$elsewhere}/login.json", 'a login');

        symlink("{$elsewhere}/login.json", "{$folder}/process.log");
        symlink($elsewhere, "{$folder}/linked");

        $files = $this->app->make(JournalFilesystem::class);

        $this->assertTrue($files->textEndIn($folder, 'process.log', 100)->isEmpty());
        $this->assertTrue($files->textEndIn($folder, 'linked/login.json', 100)->isEmpty());
        $this->assertTrue($files->textEndIn($folder, '../'.basename($elsewhere).'/login.json', 100)->isEmpty());
    }

    public function test_a_link_within_the_folder_is_read(): void
    {
        $folder = $this->folder();

        File::put("{$folder}/one.log", 'printed');

        symlink("{$folder}/one.log", "{$folder}/two.log");

        $this->assertSame('printed', $this->app->make(JournalFilesystem::class)->textEndIn($folder, 'two.log', 100)->get());
    }

    public function test_a_link_that_is_swapped_all_the_time_never_gives_the_file_outside(): void
    {
        $folder = $this->folder();
        $elsewhere = $this->folder();

        File::put("{$elsewhere}/login.json", 'a login');

        $swap = 'while :; do ln -sfn "$1/login.json" "$0/next"; mv -f "$0/next" "$0/process.log"; '
            .'printf printed > "$0/plain"; mv -f "$0/plain" "$0/process.log"; done';

        $swapping = Process::start(['sh', '-c', $swap, $folder, $elsewhere]);
        $files = $this->app->make(JournalFilesystem::class);
        $read = [];

        for ($try = 0; $try < 3000 || ! array_key_exists('printed', $read); $try++) {
            $read[$files->textEndIn($folder, 'process.log', 100)->getOrElse('none')] = true;
        }

        $swapping->stop();

        $this->assertArrayNotHasKey('a login', $read);
        $this->assertArrayHasKey('printed', $read);
    }

    /**
     * The end of a file holding the text, read up to the limit.
     *
     * @param  string  $text
     * @param  int  $bytesLimit
     * @return Option<string>
     */
    private function read(string $text, int $bytesLimit): Option
    {
        $folder = $this->folder();

        File::put("{$folder}/printed.log", $text);

        return $this->app->make(JournalFilesystem::class)->textEndIn($folder, 'printed.log', $bytesLimit);
    }

    /**
     * An empty folder that goes when the test ends.
     */
    private function folder(): string
    {
        $folder = storage_path('framework/testing/files-'.Str::random(12));

        File::ensureDirectoryExists($folder);

        $this->beforeApplicationDestroyed(static fn () => File::deleteDirectory($folder));

        return $folder;
    }
}
