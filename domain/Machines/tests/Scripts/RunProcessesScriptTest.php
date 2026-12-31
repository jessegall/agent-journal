<?php

declare(strict_types=1);

namespace Domain\Machines\Tests\Scripts;

use App\Engine\Installers\Dto\InstallerCode;
use Domain\Machines\Data\ProgramTextsData;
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
        printf '%s\n' "$JOURNAL_MACHINE_OWNER" "$JOURNAL_MACHINE_OWNER_NAME" > "$STARTED.owner"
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
        $code = $this->writeScript($this->programSaying($this->texts()->started), login: 'y');

        $this->assertSame(0, $this->terminal->waitForExit());

        $started = File::lines("{$this->home}/started")->filter()->values()->all();
        $seen = File::lines("{$this->home}/seen")->filter()->values()->all();

        $this->assertSame([$code, 'meet', '--address', 'wss://journal.example/connect'], array_slice($started, 0, 4));
        $this->assertSame(
            ['places=3', 'memory=4 GB', 'disk=20 GB', 'attended=yes', 'by_itself=yes', 'login=yes'],
            array_values(array_filter(array_slice($this->answers($started), 1))),
        );
        $this->assertContains(__('machines.script_line', ['address' => 'journal.example']), $seen);
        $this->assertContains('apple bridge cloud dream', $seen);
        $this->assertContains(__('machines.script_starts_at_login'), $seen);
        $this->assertFileExists("{$this->home}/.config/journal/machine/program/1.0.0/journal-machine");
    }

    public function test_a_value_that_cannot_be_taken_is_asked_again(): void
    {
        $texts = $this->texts();

        $this->writeScript($this->programSaying($texts->started), login: 'y', refusedOnce: 'yes');

        $this->assertSame(0, $this->terminal->waitForExit());

        $started = File::lines("{$this->home}/started")->filter()->values()->all();

        $this->assertContains($texts->invalid, File::lines("{$this->home}/seen")->all());
        $this->assertSame('places=3', $this->answers($started)[1]);
    }

    public function test_a_name_with_a_control_character_is_not_taken(): void
    {
        $this->writeScript($this->programSaying());

        $script = File::get("{$this->home}/script.sh");

        File::put("{$this->home}/functions.sh", Str::beforeLast($script, 'main "$@"'));

        $steps = '. "$1"; is_name "$(printf "to\\twer")" || echo refused; is_name tower && echo taken';

        $run = Process::run(['sh', '-c', $steps, 'sh', "{$this->home}/functions.sh"]);

        $this->assertSame("refused\ntaken\n", $run->output(), $run->errorOutput());
    }

    public function test_without_a_start_at_login_the_window_stays_with_the_program(): void
    {
        $texts = $this->texts();

        $this->writeScript($this->programSaying($texts->connected, $texts->keepOpen), login: 'n');

        $this->terminal->waitFor($texts->keepOpen);
        $this->terminal->waitFor(__('machines.script_start_again').': ');
        $this->terminal->waitFor('/.local/bin/journal-machine run');
        $this->assertSame(0, $this->terminal->waitForExit());
        $this->assertStringContainsString("\nlogin=no\n", File::get("{$this->home}/started"));
    }

    public function test_a_line_that_ran_out_at_the_program_says_what_to_press(): void
    {
        $link = "{$this->home}/.local/bin/journal-machine";

        File::ensureDirectoryExists(dirname($link));

        symlink("{$this->home}/the-program-before", $link);

        $this->writeScript($this->programSaying($this->texts()->lineExpired), login: 'n');

        $this->assertSame(1, $this->terminal->waitForExit());

        $seen = File::lines("{$this->home}/seen")->filter()->values()->all();

        $this->assertContains(__('machines.script_expired'), $seen);
        $this->assertContains(__('machines.script_hint_new'), $seen);
        $this->assertSame("{$this->home}/the-program-before", readlink($link));
    }

    public function test_the_program_is_told_the_user_of_the_line_with_each_letter_of_their_name(): void
    {
        $name = "Zoë O'Brien \$(touch ran) @CODE@ @ORDER_KEY@";

        $this->writeScript($this->programSaying($this->texts()->started), login: 'y', name: $name);

        $this->assertSame(0, $this->terminal->waitForExit());
        $this->assertSame(
            [$this->current()->actor()->actorId(), $name],
            File::lines("{$this->home}/started.owner")->filter()->values()->all(),
        );
    }

    public function test_a_program_that_is_not_the_one_of_the_line_never_runs(): void
    {
        $this->writeScript($this->programSaying(), fetched: "#!/bin/sh\ntouch \"\$STARTED\"\n");

        $this->terminal->waitFor(__('machines.script_changed'));
        $this->terminal->press('escape');
        $this->assertSame(1, $this->terminal->waitForExit());
        $this->assertFileDoesNotExist("{$this->home}/started");
        $this->assertDirectoryDoesNotExist("{$this->home}/.config/journal/machine/program");
    }

    public function test_a_journal_that_doesnt_answer_offers_another_try(): void
    {
        $this->writeScript($this->programSaying(), failures: 1);

        $this->terminal->waitFor(__('machines.script_unreachable'));
        $this->terminal->press('enter');
        $this->terminal->waitFor(__('machines.script_places'));
        $this->assertCount(2, File::lines("{$this->home}/fetched")->filter());
    }

    public function test_an_unknown_system_is_said_and_nothing_is_fetched(): void
    {
        $this->addProgram('uname', 'echo Plan9');

        $this->writeScript($this->programSaying());

        $this->terminal->waitFor(__('machines.script_unsupported'));
        $this->assertFileDoesNotExist("{$this->home}/fetched");
    }

    /**
     * What the real program says, by the keys of its texts.
     */
    private function texts(): ProgramTextsData
    {
        return ProgramTextsData::from(File::json(base_path('resources/machines/texts.json')));
    }

    /**
     * The program that takes the answers, shows the four words as the real one does and then says these lines.
     */
    private function programSaying(string ...$lines): string
    {
        $texts = $this->texts();
        $said = array_map(escapeshellarg(...), [$texts->compare, 'apple bridge cloud dream', $texts->press, ...$lines]);

        return self::PROGRAM."printf '%s\\n' ".implode(' ', $said)."\n";
    }

    /**
     * Makes a line, and starts its script in a terminal with a curl that hands out the program, or another file, after
     * the given number of failures. With a login answer the screens answer themselves, as the menu of the test does.
     * Gives the code of the line.
     */
    private function writeScript(
        string $program,
        string $fetched = '',
        int $failures = 0,
        string $login = '',
        string $refusedOnce = '',
        string $name = 'Tester',
    ): string {
        $user = $this->actor();
        $user->name = $name;
        $user->save();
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

    /**
     * The answers among the arguments the program was started with.
     *
     * @param  list<string>  $arguments
     * @return list<string>
     */
    private function answers(array $arguments): array
    {
        $after = array_keys($arguments, '--answer', true);

        return array_map(static fn (int $at): string => $arguments[$at + 1], $after);
    }

    private function addProgram(string $name, string $body): void
    {
        File::put("{$this->home}/bin/{$name}", "#!/bin/sh\n{$body}\n");
        File::chmod("{$this->home}/bin/{$name}", 0755);
    }
}
