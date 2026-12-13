<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\FileEndReader;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Illuminate\Support\Facades\File;

#[Tests(FileEndReader::class)]
final class FileEndReaderTest extends EngineTestCase
{
    public function test_only_the_last_bytes_of_a_file_are_read(): void
    {
        $this->assertSame('6789', $this->read('0123456789', 4));
        $this->assertSame('0123456789', $this->read('0123456789', 100));
        $this->assertSame('', $this->read('', 4));
    }

    public function test_a_character_cut_in_half_at_the_start_is_left_out(): void
    {
        $this->assertSame('bc', $this->read("a\u{00E9}bc", 3));
    }

    public function test_a_file_that_is_not_there_reads_as_empty(): void
    {
        $this->assertSame('', $this->app->make(FileEndReader::class)->read('/nowhere/at-all.log', 4));
    }

    private function read(string $text, int $bytesLimit): string
    {
        $path = storage_path('framework/testing/file-end-'.uniqid());

        File::put($path, $text);

        $this->beforeApplicationDestroyed(static fn () => File::delete($path));

        return $this->app->make(FileEndReader::class)->read($path, $bytesLimit);
    }
}
