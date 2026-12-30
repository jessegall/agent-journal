<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Scripts;

use Illuminate\Process\ProcessResult;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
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
     * How a driver of the fixtures ends that the display shows in a terminal.
     */
    private function shownDriver(string $driver): ProcessResult
    {
        $display = base_path('domain/Terminals/resources/terminal/lib/terminal-display.sh');
        $executable = base_path("tests/Fixtures/Terminals/{$driver}");

        return Process::timeout(20)->run([
            'script',
            '--quiet',
            '--return',
            '--command',
            "stty rows 20 columns 80; sh '{$display}' '{$executable}'",
            '/dev/null',
        ]);
    }
}
