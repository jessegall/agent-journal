<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Files\JournalFilesystem;
use App\Engine\Options\Option;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Illuminate\Support\Facades\File;

#[EngineTest(JournalFilesystem::class)]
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
        $this->assertTrue($this->app->make(JournalFilesystem::class)->textEndOf('/nowhere/at-all.log', 4)->isEmpty());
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
        $path = storage_path('framework/testing/file-end-'.uniqid());

        File::put($path, $text);

        $this->beforeApplicationDestroyed(static fn () => File::delete($path));

        return $this->app->make(JournalFilesystem::class)->textEndOf($path, $bytesLimit);
    }
}
