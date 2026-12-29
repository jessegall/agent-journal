<?php

declare(strict_types=1);

namespace Domain\Machines\Tests\Scripts;

use Domain\Machines\Models\MachineOffer;
use Domain\Machines\Support\ProcessLine;
use Domain\Machines\Tests\Concerns\OffersProcessLines;
use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * Runs the script of a real line, with a curl and a uname of the test in front of those of the system.
 */
#[TestSubject('domain/Machines/resources/terminal/run-processes.sh')]
final class RunProcessesScriptTest extends EngineTestCase
{
    use OffersProcessLines;

    private string $home;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->home = sys_get_temp_dir().'/journal-line-'.Str::random(8);

        File::ensureDirectoryExists("{$this->home}/bin");

        $this->beforeApplicationDestroyed(fn (): bool => File::deleteDirectory($this->home));
    }

    public function test_the_checked_program_starts_with_the_code_and_the_script_removes_itself(): void
    {
        [$number, $code] = $this->lineWithProgram();

        $run = $this->runScript($code);

        $this->assertTrue($run->successful(), $run->errorOutput());
        $this->assertFileDoesNotExist("{$this->home}/script.sh");
        $this->assertFileExists("{$this->home}/.config/journal/machine/program/1.0.0/journal-machine");

        $started = File::lines("{$this->home}/started")->filter()->values()->all();

        $this->assertSame([$code, 'meet', '--address', 'wss://journal.example/connect'], array_slice($started, 0, 4));
        $this->assertSame(['--meeting', $number], array_slice($started, 8, 2));
    }

    public function test_a_program_that_is_not_the_one_of_the_line_never_runs(): void
    {
        [, $code] = $this->lineWithProgram("#!/bin/sh\ntouch \"\$STARTED\"\n");

        $run = $this->runScript($code);

        $this->assertFalse($run->successful());
        $this->assertFileDoesNotExist("{$this->home}/started");
        $this->assertDirectoryDoesNotExist("{$this->home}/.config/journal/machine/program");
    }

    public function test_a_script_that_was_changed_on_its_way_never_runs(): void
    {
        [$number] = $this->lineWithProgram();
        $line = app(ProcessLine::class)->commandOf(MachineOffer::query()->findOrFail($number));

        $this->addProgram('curl', <<<SH
            while [ "\$1" != -o ]; do shift; done
            printf 'touch "{$this->home}/ran"\n' > "\$2"
            SH);

        $run = Process::env(['HOME' => $this->home, 'PATH' => "{$this->home}/bin:".getenv('PATH')])
            ->run(['sh', '-c', $line]);

        $this->assertFalse($run->successful());
        $this->assertFileDoesNotExist("{$this->home}/ran");
    }

    public function test_an_unknown_system_is_said_and_nothing_is_fetched(): void
    {
        [, $code] = $this->lineWithProgram();

        $this->addProgram('uname', 'echo Plan9');

        $run = $this->runScript($code);

        $this->assertStringContainsString(__('machines.script_unsupported'), $run->errorOutput());
        $this->assertFileDoesNotExist("{$this->home}/fetched");
    }

    /**
     * Makes a line, writes its script and a curl that hands out the program of it, or another one.
     *
     * @return array{string, string} the number and the code of the line
     */
    private function lineWithProgram(string $instead = ''): array
    {
        $this->actor();
        $this->openSecureJournal();

        $program = $this->sealProgram();

        [, $offer] = $this->offerProcessLine();
        $folder = dirname($program->files['linux-arm']);

        if ($instead !== '') {
            foreach ($program->files as $file) {
                File::put($file, $instead);
            }
        }

        File::put("{$this->home}/script.sh", $offer->script);

        $this->addProgram('curl', <<<SH
            while [ "\$#" -gt 1 ]; do
                [ "\$1" != -o ] || target=\$2
                shift
            done
            echo "\$1" >> "{$this->home}/fetched"
            cp "{$folder}/\${1##*/}" "\$target"
            SH);

        return [$offer->id, $offer->oneTimeCode()->get()];
    }

    private function addProgram(string $name, string $body): void
    {
        File::put("{$this->home}/bin/{$name}", "#!/bin/sh\n{$body}\n");
        File::chmod("{$this->home}/bin/{$name}", 0755);
    }

    private function runScript(string $code): ProcessResult
    {
        return Process::env([
            'HOME' => $this->home,
            'PATH' => "{$this->home}/bin:".getenv('PATH'),
            'XDG_CONFIG_HOME' => '',
            'STARTED' => "{$this->home}/started",
        ])->run(['sh', "{$this->home}/script.sh", $code]);
    }
}
