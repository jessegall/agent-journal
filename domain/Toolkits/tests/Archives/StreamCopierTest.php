<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Archives;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Toolkits\Archives\StreamCopier;
use Domain\Toolkits\Exceptions\ArchiveRefused;
use Illuminate\Support\Facades\File;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(StreamCopier::class)]
final class StreamCopierTest extends EngineTestCase
{
    /**
     * The program.
     */
    private const string PROGRAM = 'a program of some bytes';

    public function test_a_member_of_its_length_is_copied_whole(): void
    {
        $destination = $this->destination();

        $this->app->make(StreamCopier::class)->copy(
            $this->sourceOf(self::PROGRAM),
            $destination,
            Option::fromValue(strlen(self::PROGRAM)),
        );

        $this->assertSame(self::PROGRAM, File::get($destination));
    }

    public function test_a_member_shorter_than_its_length_is_refused(): void
    {
        $length = strlen(self::PROGRAM) + 10;

        $this->expectException(ArchiveRefused::class);

        $this->app->make(StreamCopier::class)->copy(
            $this->sourceOf(self::PROGRAM),
            $this->destination(),
            Option::fromValue($length),
        );
    }

    public function test_a_member_whose_length_passes_the_limit_is_refused_before_it_is_copied(): void
    {
        $destination = $this->destination();

        $this->assertThrows(
            fn () => $this->app->make(StreamCopier::class)->copy(
                $this->sourceOf(self::PROGRAM),
                $destination,
                new Some(600_000_000),
            ),
            ArchiveRefused::class,
        );

        $this->assertFalse(File::exists($destination));
    }

    /**
     * A stream that reads the text.
     *
     * @param  string  $text
     * @return resource
     */
    private function sourceOf(string $text): mixed
    {
        $source = fopen('php://memory', 'r+b');

        fwrite($source, $text);

        rewind($source);

        return $source;
    }

    /**
     * A file path in the test's own scratch folder, not there yet.
     */
    private function destination(): string
    {
        $folder = storage_path('framework/testing/stream-copier');

        File::ensureDirectoryExists($folder);

        return $folder.'/'.uniqid('program-', true);
    }
}
