<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Scripts;

use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('domain/Terminals/resources/terminal/lib/installed-programs.sh')]
final class InstalledProgramsScriptTest extends EngineTestCase
{
    private const string SCRIPT = '. resources/terminal/lib/texts.sh
. domain/Terminals/resources/terminal/lib/machine-drivers.sh
. domain/Terminals/resources/terminal/lib/installed-programs.sh
offer_installed_programs "$1"';

    #[TestWith([['claude'], '', 'claude'])]
    #[TestWith([['claude', 'codex'], 'codex', 'claude,codex'])]
    public function test_the_installed_programs_are_offered(array $programs, string $named, string $offered): void
    {
        $result = $this->offer($programs, $named);

        $this->assertSame(0, $result->exitCode(), $result->errorOutput());
        $this->assertSame($offered, trim($result->output()));
    }

    #[TestWith([[], ''])]
    #[TestWith([['claude'], 'codex'])]
    public function test_without_the_program_nothing_is_offered(array $programs, string $named): void
    {
        $result = $this->offer($programs, $named);

        $this->assertSame(2, $result->exitCode());
        $this->assertSame('', $result->output());
        $this->assertStringContainsString('curl -fsSL', $result->errorOutput());
    }

    /**
     * Runs the check on a machine that has the programs.
     *
     * @param  list<string>  $programs
     */
    private function offer(array $programs, string $named): ProcessResult
    {
        $bin = sys_get_temp_dir().'/programs-'.Str::random(8);
        File::ensureDirectoryExists($bin);
        $this->beforeApplicationDestroyed(static fn (): bool => File::deleteDirectory($bin));

        foreach (['cat', 'tr', 'grep'] as $tool) {
            File::link(trim(Process::run("command -v {$tool}")->output()), "{$bin}/{$tool}");
        }

        foreach ($programs as $program) {
            File::put("{$bin}/{$program}", "#!/bin/sh\n");
            File::chmod("{$bin}/{$program}", 0755);
        }

        return Process::path(base_path())
            ->env([
                'PATH' => $bin,
                'JOURNAL_BUNDLE' => base_path('domain/Terminals/resources/terminal'),
                'JOURNAL_TEXTS' => base_path('resources/terminal/texts.tsv'),
            ])
            ->run(['/bin/sh', '-c', self::SCRIPT, 'sh', $named]);
    }
}
