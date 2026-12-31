<?php

declare(strict_types=1);

namespace Domain\Machines\Tests\Scripts;

use App\Engine\Installers\Dto\InstallerCode;
use Domain\Machines\Installers\MachineInstaller;
use Domain\Machines\Tests\Concerns\OffersProcessLines;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\Terminal\TerminalSession;

/**
 * Runs the script of a real line in a real terminal, piped into the shell as the command does, with a curl of the test
 * in front of that of the system and a program that says what the real one says.
 */
#[TestSubject('domain/Machines/resources/terminal/run-processes.sh')]
final class RunProcessesScriptTest extends EngineTestCase
{
    use OffersProcessLines;

    private const string PROGRAM = <<<'SH'
        #!/bin/sh
        printf '%s\n' "$JOURNAL_MACHINE_CODE" "$@" > "$STARTED"
        while IFS= read -r answer; do printf '%s\n' "$answer" >> "$STARTED.answers"; done
        printf 'Compare these words with the journal\napple bridge cloud dream\nThen press there\n'

        SH;

    private string $home;

    private TerminalSession|null $terminal = null;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->home = sys_get_temp_dir().'/journal-line-'.Str::random(8);

        File::ensureDirectoryExists("{$this->home}/bin");

        $this->beforeApplicationDestroyed(function (): void {
            $this->terminal?->close();

            File::deleteDirectory($this->home);
        });
    }

    public function test_the_questions_go_to_the_checked_program_and_a_start_at_login_ends_the_script(): void
    {
        $code = $this->writeScript(self::PROGRAM."printf 'Connected · Runs processes · Starts at login\\n'\n", login: 'y');

        $this->assertSame(0, $this->terminal->waitForExit());

        $started = File::lines("{$this->home}/started")->filter()->values()->all();
        $answers = File::lines("{$this->home}/started.answers")->filter()->values()->all();
        $seen = File::lines("{$this->home}/seen")->filter()->values()->all();

        $this->assertSame([$code, 'meet', '--address', 'wss://journal.example/connect'], array_slice($started, 0, 4));
        $this->assertSame(['3', '4 GB', '20 GB', 'y'], array_slice($answers, 1));
        $this->assertContains(__('machines.script_line', ['address' => 'journal.example']), $seen);
        $this->assertContains('apple bridge cloud dream', $seen);
        $this->assertContains(__('machines.script_starts_at_login'), $seen);
        $this->assertFileExists("{$this->home}/.config/journal/machine/program/1.0.0/journal-machine");
    }

    public function test_a_value_that_cannot_be_taken_is_asked_again(): void
    {
        $connects = "printf 'Connected · Runs processes · Starts at login\\n'\n";

        $this->writeScript(self::PROGRAM.$connects, login: 'y', refusedOnce: 'yes');

        $this->assertSame(0, $this->terminal->waitForExit());

        $answers = File::lines("{$this->home}/started.answers")->filter()->values()->all();

        $this->assertContains('Not possible', File::lines("{$this->home}/seen")->all());
        $this->assertSame('3', $answers[1]);
    }

    public function test_a_name_with_a_control_character_is_not_taken(): void
    {
        $this->writeScript(self::PROGRAM);

        $script = File::get("{$this->home}/script.sh");

        File::put("{$this->home}/functions.sh", Str::beforeLast($script, 'main "$@"'));

        $steps = '. "$1"; is_name "$(printf "to\\twer")" || echo refused; is_name tower && echo taken';

        $run = Process::run(['sh', '-c', $steps, 'sh', "{$this->home}/functions.sh"]);

        $this->assertSame("refused\ntaken\n", $run->output(), $run->errorOutput());
    }

    public function test_without_a_start_at_login_the_window_stays_with_the_program(): void
    {
        $this->writeScript(self::PROGRAM."printf 'Connected · Runs processes\\nKeep this window open\\n'\n", login: 'n');

        $this->terminal->waitFor('Keep this window open');
        $this->assertSame(0, $this->terminal->waitForExit());
        $this->assertStringContainsString("\nn\n", File::get("{$this->home}/started.answers"));
    }

    public function test_a_line_that_ran_out_at_the_program_says_what_to_press(): void
    {
        $link = "{$this->home}/.local/bin/journal-machine";

        File::ensureDirectoryExists(dirname($link));

        symlink("{$this->home}/the-program-before", $link);

        $this->writeScript(self::PROGRAM."printf 'Line expired · Get a new one in the journal\\n'\n", login: 'n');

        $this->assertSame(1, $this->terminal->waitForExit());

        $seen = File::lines("{$this->home}/seen")->filter()->values()->all();

        $this->assertContains(__('machines.script_expired'), $seen);
        $this->assertContains(__('machines.script_hint_new'), $seen);
        $this->assertSame("{$this->home}/the-program-before", readlink($link));
    }

    public function test_a_program_that_is_not_the_one_of_the_line_never_runs(): void
    {
        $this->writeScript(self::PROGRAM, fetched: "#!/bin/sh\ntouch \"\$STARTED\"\n");

        $this->terminal->waitFor(__('machines.script_changed'));
        $this->terminal->press('escape');
        $this->assertSame(1, $this->terminal->waitForExit());
        $this->assertFileDoesNotExist("{$this->home}/started");
        $this->assertDirectoryDoesNotExist("{$this->home}/.config/journal/machine/program");
    }

    public function test_a_journal_that_doesnt_answer_offers_another_try(): void
    {
        $this->writeScript(self::PROGRAM, failures: 1);

        $this->terminal->waitFor(__('machines.script_unreachable'));
        $this->terminal->press('enter');
        $this->terminal->waitFor(__('machines.script_places'));
        $this->assertCount(2, File::lines("{$this->home}/fetched")->filter());
    }

    public function test_an_unknown_system_is_said_and_nothing_is_fetched(): void
    {
        $this->addProgram('uname', 'echo Plan9');

        $this->writeScript(self::PROGRAM);

        $this->terminal->waitFor(__('machines.script_unsupported'));
        $this->assertFileDoesNotExist("{$this->home}/fetched");
    }

    /**
     * Makes a line, and starts its script in a terminal with a curl that hands out the program, or another file, after
     * the given number of failures. With a login answer the screens answer themselves, as the menu of the test does.
     * Gives the code of the line.
     */
    private function writeScript(string $program, string $fetched = '', int $failures = 0, string $login = '', string $refusedOnce = ''): string
    {
        $this->actor();
        $this->openSecureJournal();

        $this->sealProgram(body: $program);

        [, $offer] = $this->offerProcessLine();
        $code = $offer->oneTimeCode()->get();

        File::put("{$this->home}/served", $fetched === '' ? $program : $fetched);
        $script = app(MachineInstaller::class)->scriptFor(new InstallerCode($code))->get();

        File::put("{$this->home}/script.sh", $login === '' ? $script : $this->withAnsweringMenu($script));
        File::put("{$this->home}/failures", (string) $failures);

        $this->addProgram('curl', <<<SH
            while [ "\$#" -gt 1 ]; do
                [ "\$1" != -o ] || target=\$2
                shift
            done
            echo "\$1" >> "{$this->home}/fetched"
            read -r left < "{$this->home}/failures"
            if [ "\$left" -gt 0 ]; then echo \$((left - 1)) > "{$this->home}/failures"; exit 7; fi
            cp "{$this->home}/served" "\$target"
            SH);

        $this->terminal = new TerminalSession("sh -c 'cat {$this->home}/script.sh | sh'", [
            'HOME' => $this->home,
            'PATH' => "{$this->home}/bin:".getenv('PATH'),
            'XDG_CONFIG_HOME' => '',
            'STARTED' => "{$this->home}/started",
            'SEEN' => "{$this->home}/seen",
            'LOGIN' => $login,
            'REFUSED_ONCE' => $refusedOnce,
            'TMPDIR' => $this->home,
        ], 100, 30);

        return $code;
    }

    /**
     * The script with the menu library of the test in place of the one that draws.
     */
    private function withAnsweringMenu(string $script): string
    {
        $menu = rtrim(File::get(base_path('resources/terminal/lib/menu.sh')), "\n");
        $answers = rtrim(File::get(base_path('tests/Fixtures/TerminalMenu/machine-line/menu.sh')), "\n");

        return str_replace($menu, $answers, $script);
    }

    private function addProgram(string $name, string $body): void
    {
        File::put("{$this->home}/bin/{$name}", "#!/bin/sh\n{$body}\n");
        File::chmod("{$this->home}/bin/{$name}", 0755);
    }
}
