<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Scripts;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * The screens before a driver starts, shown for real by the display with a made-up driver.
 */
#[TestSubject('domain/Terminals/resources/terminal/lib/start-screens.sh')]
final class StartScreensScriptTest extends EngineTestCase
{
    /**
     * What Claude 2.1.358 shows as it starts with a token that is refused, at 120 columns.
     */
    private const string REFUSED_AT_START = <<<'SCREEN'
        ▝▜██████▀  Haiku 5.5 · Claude subscription
        ⚠ Remote managed settings failed to load (authentication rejected (401)) · no remote policy applied · /status for
          details
        ❯ Ask anything
        SCREEN;

    /**
     * What it shows after the first message.
     */
    private const string REFUSED_IN_TURN = <<<'SCREEN'
        ❯ Say only the word heron.
        ∷ Please run /login · API Error: 401 OAuth access token is invalid.
        ────────────────────────────────
        ❯ Once fixed, send a message
        ────────────────────────────────
          ⏸ manual mode on · ? for shortcuts
        SCREEN;

    private string $folder;

    #[TimeLimit(seconds: 20, reason: 'The watch looks at the screen and presses a key at a time, as it does for real.')]
    public function test_a_session_of_another_account_goes_on_as_a_copy_by_the_text_of_the_lines(): void
    {
        $result = $this->shown(driver: '');

        $this->assertSame("copied\n", $result);
        $this->assertFileDoesNotExist("{$this->folder}/told");
    }

    #[TimeLimit(seconds: 20, reason: 'The watch waits for a screen to stand still before it tells the chat.')]
    public function test_a_screen_nobody_knows_is_told_to_the_chat_and_nothing_is_pressed(): void
    {
        $result = $this->shown(driver: 'unknown');

        $this->assertSame("nothing pressed\n", $result);

        $this->assertSame(
            'header = "Journal-Screen-Question: Accept the new terms? / ❯ No / Yes / enter to confirm"',
            trim(File::get("{$this->folder}/told")),
        );
    }

    #[TimeLimit(seconds: 25, reason: 'The driver stands still for some checks before the display looks again.')]
    public function test_a_screen_that_appears_in_a_turn_and_stands_still_is_told_to_the_chat(): void
    {
        $result = $this->shown(driver: 'midturn', timeout: 20);

        $this->assertSame("nothing pressed\n", $result);
        $this->assertSame(
            'header = "Journal-Screen-Question: Accept the new terms? / ❯ No / Yes / enter to confirm"',
            trim(File::get("{$this->folder}/told")),
        );
    }

    #[TestWith(['start', self::REFUSED_AT_START, 'left'])]
    #[TestWith(['turn', self::REFUSED_IN_TURN, 'left'])]
    #[TestWith(['turn', "⏺ Please run /login · API Error: 401\n❯ And now?\n⏺ Fine.\n❯ Ask\n  ? for shortcuts", 'kept'])]
    #[TestWith(['turn', "⏺ It said: Please run /login · API Error: 401\n❯ Ask\n  ? for shortcuts", 'kept'])]
    public function test_a_refused_login_is_known_by_the_words_of_claude(string $place, string $screen, string $end): void
    {
        $result = $this->checked(<<<'SHELL'
            may_go_back() { return 0; }
            JOURNAL_CHAT_FOLDER=$1
            place=${2%%|*}
            leave_refused_login "$1" "${2#*|}" "$place" && [ -e "$1/login-refused" ] && [ -e "$1/disconnected" ] &&
                echo left || echo kept
            SHELL, "{$place}|{$screen}");

        $this->assertSame($end, trim($result));
    }

    public function test_a_refused_login_stays_when_there_is_no_account_to_go_back_to(): void
    {
        $result = $this->checked(<<<'SHELL'
            may_go_back() { return 1; }
            JOURNAL_CHAT_FOLDER=$1
            leave_refused_login "$1" "$2" turn || echo kept
            [ -e "$1/disconnected" ] || echo open
            SHELL, self::REFUSED_IN_TURN);

        $this->assertSame("kept\nopen\n", $result);
    }

    public function test_a_quiet_terminal_is_looked_at_once_until_it_prints_again(): void
    {
        $result = $this->checked(<<<'SHELL'
            count() { for step in 1 2 3 4 5 6 7 8; do check_standing_screen "$1"; [ ! -e "$1/stood" ] || break; done; }
            touch -t 202001010000 "$1/terminal"
            count "$1"; [ -e "$1/stood" ] && echo looked; rm "$1/stood"
            count "$1"; [ -e "$1/stood" ] || echo at-rest
            touch -t 203001010000 "$1/terminal"; check_standing_screen "$1"; touch -t 202001010000 "$1/terminal"
            count "$1"; [ -e "$1/stood" ] && echo looked-again
            SHELL);

        $this->assertSame("looked\nat-rest\nlooked-again\n", $result);
    }

    #[TestWith(['Old text: enter to confirm\n❯ Ask anything', ''])]
    #[TestWith(["Add credits?\nenter to confirm", 'told'])]
    public function test_a_standing_screen_is_told_once_and_only_by_its_last_line(string $screen, string $told): void
    {
        $result = $this->checked(<<<'SHELL'
            tell_screen() { echo told; }
            answer_screen() { return 1; }
            screen=$(printf "$2")
            handle_standing_screen "$1" "$screen"
            handle_standing_screen "$1" "$screen"
            SHELL, $screen);

        $this->assertSame($told, trim($result));
    }

    /**
     * What the steps print, run on a folder whose driver's terminal is a plain file.
     */
    private function checked(string $steps, string $argument = ''): string
    {
        $folder = sys_get_temp_dir().'/standing-screen-'.Str::random(8);
        $watch = base_path('domain/Terminals/resources/terminal/lib/start-screens.sh');
        $table = base_path('domain/Terminals/resources/terminal/screens/claude.json');

        File::ensureDirectoryExists($folder);
        File::put("{$folder}/terminal", '');
        File::put("{$folder}/tty", "{$folder}/terminal\n");

        return Process::env(['JOURNAL_SCREEN_DRIVER' => 'claude', 'SCREEN_MENUS' => $table])
            ->run(['sh', '-c', ". '{$watch}'\n{$steps}", 'sh', $folder, $argument])
            ->output();
    }

    /**
     * What became of the made-up driver the display showed; nothing when it still waited at the end.
     */
    private function shown(string $driver, int $timeout = 15): string
    {
        $this->folder = sys_get_temp_dir().'/start-screens-'.Str::random(8);

        $lib = "{$this->folder}/bundle/lib";

        File::ensureDirectoryExists("{$this->folder}/bundle/screens");
        File::ensureDirectoryExists($lib);
        File::ensureDirectoryExists("{$this->folder}/chat");

        File::put("{$this->folder}/origin", "http://journal.test\n");

        File::copy(base_path('domain/Terminals/resources/terminal/lib/screen-text.jq'), "{$lib}/screen-text.jq");
        File::copy(base_path('domain/Terminals/resources/terminal/lib/screen-answer.jq'), "{$lib}/screen-answer.jq");
        File::copy(
            base_path('domain/Terminals/resources/terminal/screens/claude.json'),
            "{$this->folder}/bundle/screens/claude.json",
        );

        File::put("{$lib}/signed-request.sh", "send_signed_lines() { cat >> \"\$TOLD\"; }\n");

        $display = base_path('domain/Terminals/resources/terminal/lib/terminal-display.sh');
        $fixture = base_path('tests/Fixtures/Terminals/account-screen-driver.sh');
        $command = "stty rows 20 columns 80; timeout --foreground {$timeout} sh '{$display}' sh '{$fixture}' {$driver}";

        Process::env([
            'JOURNAL_BUNDLE' => "{$this->folder}/bundle",
            'JOURNAL_CHAT_FOLDER' => "{$this->folder}/chat",
            'JOURNAL_SCREEN_DRIVER' => 'claude',
            'JOURNAL_SCREEN_LOOKS' => '1 1 1 1 1',
            'JOURNAL_SCREEN_TOLD_AFTER' => '2',
            'JOURNAL_SCREEN_CHECK_EVERY' => '1',
            'JOURNAL_ORIGIN_FILE' => "{$this->folder}/origin",
            'RESULT' => "{$this->folder}/result",
            'TOLD' => "{$this->folder}/told",
        ])->timeout(18)->run(['script', '--quiet', '--return', '--command', $command, '/dev/null']);

        if (File::exists("{$this->folder}/result")) {
            return File::get("{$this->folder}/result");
        }

        return '';
    }
}
