<?php

declare(strict_types=1);

namespace Tests\Engine\Updates;

use App\Engine\Updates\SharedFileReader;
use Illuminate\Contracts\Filesystem\FileNotFoundException;
use Illuminate\Filesystem\Filesystem;
use RuntimeException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SharedFileReader::class)]
final class SharedFileReaderTest extends EngineTestCase
{
    public function test_a_file_that_goes_between_the_look_and_the_read_gives_none(): void
    {
        $files = $this->createStub(Filesystem::class);
        $files->method('exists')->willReturn(true);
        $files->method('get')->willThrowException(new FileNotFoundException());
        $files->method('lastModified')->willThrowException(new RuntimeException('stat failed'));

        $reader = new SharedFileReader($files);

        $this->assertTrue($reader->textOf('/updates/docker-memory')->isEmpty());
        $this->assertTrue($reader->writtenAt('/updates/docker-memory')->isEmpty());
    }
}
