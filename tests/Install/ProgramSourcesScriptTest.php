<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * Covers asking the programs of an image what they were built from, with stand-ins that answer as each program does.
 */
#[TestSubject('scripts/lib/program-sources.sh')]
final class ProgramSourcesScriptTest extends EngineTestCase
{
    private const string RELEASE = '1111111111111111111111111111111111111111111111111111111111111111';

    private const string OTHER = '2222222222222222222222222222222222222222222222222222222222222222';

    private string $folder;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = sys_get_temp_dir().'/journal-program-sources-'.getmypid();

        File::ensureDirectoryExists("{$this->folder}/release/rust");
        File::ensureDirectoryExists("{$this->folder}/bin");
        File::put("{$this->folder}/release/rust/sources.sh", 'echo '.self::RELEASE."\n");
        $this->program('timeout', 'shift; exec "$@"');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        File::deleteDirectory($this->folder);

        parent::tearDown();
    }

    #[TestWith(['echo '.self::RELEASE, '0'], 'built from the release')]
    #[TestWith(['echo '.self::OTHER, '1 file-edits'], 'built from other files')]
    #[TestWith(['echo "unexpected argument --sources" >&2; exit 2', '0'], 'from before it could say')]
    #[TestWith(['echo "Usage: file-edits <command>"', '0'], 'from before, ending well')]
    public function test_only_a_program_that_says_other_sources_is_refused(string $program, string $outcome): void
    {
        $this->program('file-edits', $program);

        $this->assertSame($outcome, $this->check('run_here'));
    }

    public function test_an_image_that_cannot_be_run_is_not_taken_as_checked(): void
    {
        $this->assertSame('2', $this->check('false'));
    }

    public function test_a_release_from_before_the_programs_said_it_runs_nothing(): void
    {
        File::delete("{$this->folder}/release/rust/sources.sh");

        $this->assertSame('0', $this->check('false'));
    }

    /**
     * Puts a program of this image on its path.
     */
    private function program(string $name, string $script): void
    {
        File::put("{$this->folder}/bin/{$name}", "#!/bin/sh\n{$script}\n");
        File::chmod("{$this->folder}/bin/{$name}", 0755);
    }

    /**
     * What the check of the hooks image returns, with the program it names.
     */
    private function check(string $runner): string
    {
        $code = <<<'SH'
            . "$1"
            run_here() { code=$2; shift 2; PATH="$BIN:$PATH" sh -c "$code" sh "$@"; }
            status=0
            check_program_sources "$2" hooks image "$3" || status=$?
            echo "$status ${OTHER_PROGRAM:-}"
            SH;

        $library = base_path('scripts/lib/program-sources.sh');
        $result = Process::env(['BIN' => "{$this->folder}/bin"])
            ->run(['sh', '-c', $code, 'sh', $library, "{$this->folder}/release", $runner]);

        return trim($result->throw()->output());
    }
}
