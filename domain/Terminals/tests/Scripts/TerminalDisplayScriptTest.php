<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Scripts;

use Illuminate\Process\ProcessResult;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\Process\ExecutableFinder;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\Terminal\TerminalSession;
use Tests\Support\TimeLimits\TimeLimit;

#[TestSubject('domain/Terminals/resources/terminal/lib/terminal-display.sh')]
final class TerminalDisplayScriptTest extends EngineTestCase
{
    public function test_the_driver_is_shown_again_after_the_process_that_shows_it_was_stopped(): void
    {
        $result = $this->shownDriver('display-driver.sh');

        $this->assertTrue($result->successful(), $result->output());
        $this->assertStringContainsString('shown again', $result->output());
    }

    public function test_a_model_chosen_in_the_journal_is_typed_and_confirmed(): void
    {
        $result = $this->shownDriver('settings-driver.sh');

        $this->assertTrue($result->successful(), $result->output());
        $this->assertStringContainsString('typed /model opus', $result->output());
        $this->assertStringContainsString('confirmed with []', $result->output());
    }

    #[TimeLimit(seconds: 10, reason: 'The display looks twice before the question is answered, as it does for real.')]
    public function test_a_choice_is_not_typed_while_the_driver_shows_a_question_of_its_own(): void
    {
        $result = $this->shownDriver('asking-driver.sh');

        $this->assertTrue($result->successful(), $result->output());
        $this->assertStringContainsString('left alone', $result->output());
        $this->assertStringContainsString('typed /effort high', $result->output());
    }

    #[TimeLimit(seconds: 15, reason: 'The driver waits for the Enter that comes a second or two later.')]
    public function test_enter_is_pressed_again_for_a_line_the_driver_did_not_take(): void
    {
        $result = $this->typedTo('lose_the_first_enter');

        $this->assertTrue($result->successful(), $result->output());
        $this->assertStringContainsString('got [work waits]', $result->output());
        $this->assertStringContainsString('again []', $result->output());
        $this->assertStringContainsString('back [half]', $result->output());
    }

    #[TimeLimit(seconds: 15, reason: 'The driver listens for a few seconds for an Enter that must not come.')]
    public function test_enter_is_pressed_once_for_a_line_the_driver_takes(): void
    {
        $result = $this->typedTo('take_the_first_enter');

        $this->assertTrue($result->successful(), $result->output());
        $this->assertStringContainsString('back [half]', $result->output());
    }

    #[TimeLimit(seconds: 15, reason: 'The driver keeps its question open for a few seconds.')]
    public function test_enter_is_not_pressed_again_while_the_driver_shows_a_question_of_its_own(): void
    {
        $result = $this->typedTo('ask_meanwhile');

        $this->assertTrue($result->successful(), $result->output());
        $this->assertStringContainsString('left alone []', $result->output());
        $this->assertStringContainsString('again []', $result->output());
    }

    #[TimeLimit(seconds: 20, reason: 'The user types, and the terminal is left alone longer than an Enter takes.')]
    public function test_enter_is_not_pressed_again_once_the_user_typed(): void
    {
        $display = base_path('domain/Terminals/resources/terminal/lib/terminal-display.sh');
        $driver = base_path('tests/Fixtures/Terminals/typed-line-driver.sh');
        $terminal = new TerminalSession("sh '{$display}' '{$driver}'", [
            'PATH' => (string) getenv('PATH'),
            'CASE' => 'be_typed_to',
            'JOURNAL_ENTER_WAITS' => '3 3 3 3 3',
        ]);

        $terminal->waitFor('got [work waits]');
        $terminal->press('mine');
        $terminal->waitFor('typed [mine]');
        $terminal->press('enter');

        $screen = $terminal->waitFor('back [half]')->text();

        $this->assertStringContainsString('sent []', $screen);
        $this->assertSame(0, $terminal->waitForExit());
    }

    #[TimeLimit(seconds: 30, reason: 'Each of the five waits takes a second or two, as the watch counts them.')]
    public function test_the_chat_says_when_a_line_is_never_taken(): void
    {
        $folder = sys_get_temp_dir().'/display-'.Str::random(8);

        File::ensureDirectoryExists("{$folder}/lib");
        File::copy(base_path('resources/terminal/lib/texts.sh'), "{$folder}/lib/texts.sh");
        File::put("{$folder}/lib/signed-request.sh", "send_signed_lines() { cat >> \"\$TOLD\"; }\n");
        File::put("{$folder}/texts.tsv", "display.line_not_taken\tNot sent\n");
        File::put("{$folder}/origin", "http://journal.test\n");

        $result = $this->typedTo('never_take_it', [
            'JOURNAL_BUNDLE' => $folder,
            'JOURNAL_ORIGIN_FILE' => "{$folder}/origin",
            'TOLD' => "{$folder}/told",
        ]);

        File::deleteDirectory($folder);

        $this->assertTrue($result->successful(), $result->output());
        $this->assertStringContainsString('more [EEEE]', $result->output());
        $this->assertStringContainsString('Journal-Screen-Question: Not sent', $result->output());
    }

    #[TimeLimit(seconds: 10, reason: 'The driver rests for a few seconds, in which the display would look.')]
    public function test_a_display_starts_no_program_while_a_typed_line_waits(): void
    {
        [$folder, $environment] = $this->countedPrograms();

        $result = $this->typedTo('rest', [...$environment, 'JOURNAL_ENTER_WAITS' => '60'], 'bash');

        File::deleteDirectory($folder);

        $this->assertTrue($result->successful(), $result->output());
        $this->assertStringContainsString('started []', $result->output());
    }

    #[TimeLimit(seconds: 10, reason: 'It starts a terminal and waits for the display to go on with other lines.')]
    public function test_a_display_goes_on_with_the_lines_of_a_newer_client_while_its_driver_runs(): void
    {
        $result = $this->shownDriver('newer-client-driver.sh');

        $this->assertSame(7, $result->exitCode(), $result->output());
        $this->assertStringContainsString('goes on', $result->output());
        $this->assertStringContainsString('the same display', $result->output());
        $this->assertStringContainsString('typed work waits', $result->output());
    }

    #[TimeLimit(seconds: 10, reason: 'It starts a terminal and waits for a driver to end.')]
    public function test_the_driver_ends_with_its_terminal(): void
    {
        $result = Process::timeout(8)->run([
            'sh',
            base_path('tests/Fixtures/Terminals/close-terminal.sh'),
            base_path('domain/Terminals/resources/terminal/lib/terminal-display.sh'),
            base_path('tests/Fixtures/Terminals/lasting-driver.sh'),
        ]);

        $this->assertSame("ended\n", $result->output());
    }

    #[TimeLimit(seconds: 10, reason: 'The driver rests for a few seconds, in which the display would look.')]
    public function test_a_display_starts_no_program_while_nothing_changes(): void
    {
        [$folder, $environment] = $this->countedPrograms();

        // Bash gives a read a time limit, as the sh of a Mac does.
        $result = $this->shownDriver('resting-display-driver.sh', 'bash', $environment);

        File::deleteDirectory($folder);

        $this->assertTrue($result->successful(), $result->output());
        $this->assertMatchesRegularExpression('/started:\s*$/m', $result->output());
    }

    #[TestWith(['sh'])]
    #[TestWith(['bash'])]
    #[TimeLimit(seconds: 10, reason: 'It starts a terminal and types into it.')]
    public function test_what_is_typed_reaches_the_driver(string $shell): void
    {
        $display = base_path('domain/Terminals/resources/terminal/lib/terminal-display.sh');
        $driver = base_path('tests/Fixtures/Terminals/answering-driver.sh');
        $terminal = new TerminalSession("{$shell} '{$display}' '{$driver}'", ['PATH' => (string) getenv('PATH')]);

        $terminal->waitFor('ready');

        $terminal->press('hello');
        $terminal->press('enter');

        $terminal->waitFor('got hello');

        $this->assertSame(0, $terminal->waitForExit());
    }

    public function test_the_display_tells_that_it_shows_the_question_and_asks_it_once(): void
    {
        $folder = sys_get_temp_dir().'/display-'.Str::random(8);
        $lib = "{$folder}/lib";
        $source = base_path('domain/Terminals/resources/terminal/lib');

        File::ensureDirectoryExists($lib);
        File::put("{$lib}/digest.sh", '');
        File::put("{$lib}/signed-request.sh", "send_signed_lines() { cat >> \"\$TOLD\"; }\n");
        File::put("{$lib}/functions.sh", Str::beforeLast(File::get("{$source}/terminal-display.sh"), 'main "$@"'));
        File::copy("{$source}/switch-key.sh", "{$lib}/switch-key.sh");
        File::copy("{$source}/start-screens.sh", "{$lib}/start-screens.sh");
        File::copy("{$source}/menu-navigator.sh", "{$lib}/menu-navigator.sh");
        File::put("{$folder}/origin", "http://journal.test\n");
        File::put("{$folder}/ask-updates", '');

        // The screen stands while a second request comes in.
        $script = '. "$1/lib/functions.sh"; show_in_place() { echo screen; : > "$1/ask-updates"; }; '
            .'ask_about_updates "$1"; wait; ask_about_updates "$1"';

        $result = Process::env(['JOURNAL_ORIGIN_FILE' => "{$folder}/origin", 'TOLD' => "{$folder}/told"])
            ->run(['sh', '-c', $script, "{$lib}/terminal-display.sh", $folder]);

        $this->assertSame("screen\n", $result->output(), $result->errorOutput());
        $this->assertEqualsCanonicalizing(
            ['header = "Journal-Update-Question: shown"', 'header = "Journal-Update-Question: closed"'],
            explode("\n", trim(File::get("{$folder}/told"))),
        );
    }

    /**
     * How the driver ends that is typed a line and does with it what the case names, with an Enter again each second.
     *
     * @param  string  $case
     * @param  array<string, string>  $environment
     * @param  string  $shell
     * @return ProcessResult
     */
    private function typedTo(string $case, array $environment = [], string $shell = 'sh'): ProcessResult
    {
        $environment += ['CASE' => $case, 'JOURNAL_ENTER_WAITS' => '1 1 1 1 1'];

        return $this->shownDriver('typed-line-driver.sh', $shell, $environment);
    }

    /**
     * A folder with programs that note their start, and the environment that has a display use them.
     *
     * @return array{string, array<string, string>}
     */
    private function countedPrograms(): array
    {
        $folder = sys_get_temp_dir().'/display-'.Str::random(8);

        File::ensureDirectoryExists("{$folder}/bin");

        foreach (['cat', 'date', 'dd', 'jq', 'ps', 'sleep', 'stty'] as $program) {
            $found = new ExecutableFinder()->find($program);

            File::put("{$folder}/bin/{$program}", "#!/bin/sh\necho {$program} >> \"\$STARTED\"\nexec {$found} \"\$@\"\n");

            File::chmod("{$folder}/bin/{$program}", 0755);
        }

        return [$folder, ['PATH' => "{$folder}/bin:".getenv('PATH'), 'STARTED' => "{$folder}/started"]];
    }

    /**
     * How a driver of the fixtures ends that the display shows in a terminal.
     *
     * @param  string  $driver
     * @param  string  $shell
     * @param  array<string, string>  $environment
     * @return ProcessResult
     */
    private function shownDriver(string $driver, string $shell = 'sh', array $environment = []): ProcessResult
    {
        $display = base_path('domain/Terminals/resources/terminal/lib/terminal-display.sh');
        $executable = base_path("tests/Fixtures/Terminals/{$driver}");

        return Process::env($environment)->timeout(20)->run([
            'script',
            '--quiet',
            '--return',
            '--command',
            "stty rows 20 columns 80; {$shell} '{$display}' '{$executable}'",
            '/dev/null',
        ]);
    }
}
