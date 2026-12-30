<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Options\Option;
use App\Engine\Updates\Dto\BuildPart;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(BuildPart::class)]
final class BuildPartTest extends EngineTestCase
{
    private const string COMPILE = '#9 [hooks build 2/2] RUN cargo build --release --package hooks --package file-edits '
        .'--package connections && cp out';

    public function test_a_compile_that_prints_nothing_names_how_many_programs_it_began(): void
    {
        $log = [
            self::COMPILE,
            '#9 0.512    Compiling proc-macro2 v1.0.86',
            '#9 14.20    Compiling hooks v0.1.0 (/journal/rust/hooks)',
            '#11 [web 2/4] COPY public /srv',
            '#11 DONE 0.2s',
            '#9 90.01    Compiling file-edits v0.1.0 (/journal/rust/file-edits)',
            '#12 [app frontend 3/7] RUN npm run build',
            '#9 190.0    Compiling connections v0.1.0 (/journal/rust/connections)',
            '#12 4.01 transforming...',
        ];

        $part = self::partOf($log)->get();

        $this->assertTrue($part->isProgram);
        $this->assertSame([3, 3], [$part->number, $part->count]);
    }

    public function test_a_build_without_programs_names_the_step_that_printed_last(): void
    {
        $log = [
            '#5 [app frontend 3/7] RUN npm ci',
            '#6 [web 1/4] FROM caddy',
            '#5 2.0 added 100 packages',
        ];

        $part = self::partOf($log)->get();

        $this->assertFalse($part->isProgram);
        $this->assertSame(['app frontend', 3, 7], [$part->stage, $part->number, $part->count]);
    }

    public function test_a_header_the_build_writes_again_keeps_what_the_step_compiled(): void
    {
        $log = [self::COMPILE, '#9 1.0    Compiling hooks v0.1.0', '#6 [web 1/4] FROM caddy', self::COMPILE];

        $this->assertSame(1, self::partOf($log)->get()->number);
    }

    public function test_no_part_is_named_when_every_numbered_step_ended(): void
    {
        $log = ['Updating to bbbbbbb', '#1 [internal] load build definition', self::COMPILE, '#9 DONE 245.1s'];

        $this->assertTrue(self::partOf($log)->isEmpty());
    }

    /**
     * The part of a build whose log holds the lines.
     *
     * @param  list<string>  $lines
     * @return Option<BuildPart>
     */
    private static function partOf(array $lines): Option
    {
        return BuildPart::ofLog(implode("\n", $lines));
    }
}
