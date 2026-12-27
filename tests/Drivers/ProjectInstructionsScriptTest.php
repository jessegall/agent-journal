<?php

declare(strict_types=1);

namespace Tests\Drivers;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The instruction files of a project as Claude gets them in a terminal, with the files they import filled in.
 */
#[TestSubject('resources/terminal-drivers/claude/lib/project-instructions.sh')]
final class ProjectInstructionsScriptTest extends EngineTestCase
{
    /**
     * The folder that holds the project and what lies beside it.
     */
    private string $folder;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = sys_get_temp_dir().'/project-instructions-'.Str::random(8);

        File::ensureDirectoryExists("{$this->folder}/project/docs/deep");

        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($this->folder));
    }

    public function test_imports_are_filled_in_four_files_deep(): void
    {
        $this->write('CLAUDE.md', "0 @one.md\n");
        $this->write('one.md', "1 @two.md\n");
        $this->write('two.md', "2 @three.md\n");
        $this->write('three.md', "3 @four.md\n");
        $this->write('four.md', "4 @five.md\n");
        $this->write('five.md', "5\n");

        $this->assertSame('0 1 2 3 4 `@five.md`', $this->expanded());
    }

    public function test_an_import_in_code_stays_as_it_is(): void
    {
        $this->write('one.md', 'filled in');
        $this->write('CLAUDE.md', "See `@one.md` and @one.md\n  ```\n@one.md\n  ```\n`x`@one.md");

        $this->assertSame("See `@one.md` and filled in\n  ```\n@one.md\n  ```\n`x`filled in", $this->expanded());
    }

    #[TestWith(['@none.md'], 'a file that is not there')]
    #[TestWith(['@/etc/hosts'], 'a path from the root of the machine')]
    #[TestWith(['@../beside.md'], 'a path out of the project')]
    #[TestWith(['@link-out.md'], 'a link out of the project')]
    #[TestWith(['@CLAUDE.md'], 'the file itself')]
    #[TestWith(['@one$(id).md'], 'a name the shell would read')]
    #[TestWith(['@docs'], 'a folder')]
    public function test_an_import_that_cannot_be_filled_in_becomes_code(string $import): void
    {
        File::put("{$this->folder}/beside.md", 'beside');
        File::link('../beside.md', "{$this->folder}/project/link-out.md");

        $this->write('CLAUDE.md', "Read {$import} now");

        $this->assertSame("Read `{$import}` now", $this->expanded());
    }

    public function test_a_path_is_read_from_the_file_that_names_it_and_through_a_link(): void
    {
        $this->write('CLAUDE.md', '@docs/one.md');
        $this->write('docs/one.md', '@deep/../two.md @./link.md @../top.md');
        $this->write('docs/two.md', 'two');
        $this->write('docs/deep/three.md', 'three');
        $this->write('top.md', 'top');

        File::link('deep/three.md', "{$this->folder}/project/docs/link.md");

        $this->assertSame('two three top', $this->expanded());
    }

    public function test_every_other_text_stays_letter_for_letter(): void
    {
        $text = "# Één titel\n\n\n\tmail a@b.nl  @ twee  spaties \\n `half\n\nlaatste";

        $this->write('CLAUDE.md', $text);

        $this->assertSame($text, $this->expanded());
    }

    public function test_a_project_without_instructions_gives_nothing(): void
    {
        $this->assertSame('', $this->expanded());
    }

    /**
     * What Claude gets of the project's own CLAUDE.md.
     */
    private function expanded(): string
    {
        $run = Process::run([
            'sh', '-c', '. "$1" && print_expanded "$2" CLAUDE.md', 'sh',
            base_path('resources/terminal-drivers/claude/lib/project-instructions.sh'),
            "{$this->folder}/project",
        ]);

        $this->assertSame('', $run->errorOutput());

        return $run->output();
    }

    /**
     * Writes a file of the project.
     */
    private function write(string $path, string $text): void
    {
        File::put("{$this->folder}/project/{$path}", $text);
    }
}
