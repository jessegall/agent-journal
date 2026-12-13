<?php

declare(strict_types=1);

namespace Tests\Engine\ShellClassifying;

use App\Engine\Shell\Classifying\Embedding\SegmentShape;
use App\Engine\Shell\Parsing\Enums\ShellDialect;
use App\Engine\Shell\Parsing\ShellLineReader;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

#[EngineTest(SegmentShape::class)]
final class SegmentShapeTest extends EngineTestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function segments(): array
    {
        return [
            'a bare program' => [
                'ls',
                'ls',
            ],
            'a subcommand and an option' => [
                'git log --oneline',
                'git log --oneline',
            ],
            'an option with a value keeps only its name' => [
                'git log --format=%H',
                'git log --format',
            ],
            'a quoted text' => [
                'grep "def run"',
                'grep <text>',
            ],
            'a path' => [
                'cat src/app/main.py',
                'cat <path>',
            ],
            'a file name with an extension' => [
                'cat notes.md',
                'cat <path>',
            ],
            'a number' => [
                'head -n 20',
                'head -n <number>',
            ],
            'an expansion' => [
                'echo $HOME',
                'echo <dynamic>',
            ],
            'redirects are left out' => [
                'cat notes.md > out.txt',
                'cat <path>',
            ],
            'a value that is no plain word' => [
                'gh auth login --with-token ghp_AbC123dEf456gHi789',
                'gh auth login --with-token <value>',
            ],
            'a word with too many digits' => [
                'docker logs a1b2c3d4e5',
                'docker logs <value>',
            ],
            'a value glued to an option keeps only its letter' => [
                'gcc -Isrc/include main.c',
                'gcc -I <path>',
            ],
        ];
    }

    #[DataProvider('segments')]
    public function test_a_segment_is_written_as_its_shape(string $source, string $shape): void
    {
        $segment = $this->app->make(ShellLineReader::class)->read($source, ShellDialect::Bash)->segments[0];
        $program = $segment->programName()->get();

        $this->assertSame($shape, $this->app->make(SegmentShape::class)->of($segment, $program));
    }
}
