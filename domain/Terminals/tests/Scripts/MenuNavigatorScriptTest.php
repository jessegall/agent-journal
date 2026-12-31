<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Scripts;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * A menu no table knows, in the terminal: what is sent of it, and which keys are pressed for the answer.
 */
#[TestSubject('domain/Terminals/resources/terminal/lib/menu-navigator.sh')]
final class MenuNavigatorScriptTest extends EngineTestCase
{
    private const string TERMINAL = 'domain/Terminals/resources/terminal';

    private const string FIXTURES = 'tests/Fixtures/Terminals';

    /**
     * Shows the screen of the made-up program to the navigator, as one that stood still for a minute.
     */
    private const string NAVIGATE = 'handle_standing_screen "$1" "$(read_screen "$1")"';

    private string $folder;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = sys_get_temp_dir().'/menu-navigator-'.Str::random(8);

        File::ensureDirectoryExists("{$this->folder}/bundle/lib");
        File::ensureDirectoryExists("{$this->folder}/chat");
        File::put("{$this->folder}/keys", '');
        File::put("{$this->folder}/origin", "http://journal.test\n");

        foreach (['screen-text.jq', 'screen-answer.jq', 'screen-menu.jq'] as $name) {
            File::copy(base_path(self::TERMINAL."/lib/{$name}"), "{$this->folder}/bundle/lib/{$name}");
        }

        File::copyDirectory(base_path(self::TERMINAL.'/screens'), "{$this->folder}/bundle/screens");
        File::copy(base_path(self::FIXTURES.'/menu-journal.sh'), "{$this->folder}/bundle/lib/signed-request.sh");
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

    #[TestWith(['2', 'enter'])]
    #[TestWith(['3', 'down enter'])]
    #[TestWith(['4', 'down down enter'])]
    #[TestWith(['escape', 'escape'])]
    public function test_the_line_of_the_answer_is_pressed_with_arrows_and_enter(string $answer, string $keys): void
    {
        $this->assertSame($keys, $this->pressed(self::NAVIGATE, $answer));

        $this->assertStringContainsString(' gone"', File::get("{$this->folder}/signs"));
        $this->assertFileDoesNotExist("{$this->folder}/result");
    }

    public function test_a_line_above_the_mark_is_reached_too(): void
    {
        $keys = $this->pressed(self::NAVIGATE, '2', ['MENU_STARTS_AT' => '2']);

        $this->assertSame('up enter', $keys);
    }

    #[TestWith(['5', 'down down'], 'three arrows would be needed')]
    #[TestWith(['1', 'up up'], 'the question is no option')]
    public function test_enter_is_only_pressed_on_the_line_itself_within_three_keys(string $answer, string $keys): void
    {
        $this->assertSame($keys, $this->pressed(self::NAVIGATE, $answer));

        $this->assertStringContainsString(' stays"', File::get("{$this->folder}/signs"));
        $this->assertSame("told\n", File::get("{$this->folder}/result"));
    }

    #[TestWith(['person'])]
    #[TestWith(['yes'])]
    #[TestWith(['0'])]
    #[TestWith([''])]
    public function test_any_other_answer_presses_nothing_and_tells_the_chat(string $answer): void
    {
        $this->assertSame('', $this->pressed(self::NAVIGATE, $answer));
        $this->assertSame("told\n", File::get("{$this->folder}/result"));
    }

    public function test_a_menu_that_stays_is_pressed_once_and_then_left_to_a_person(): void
    {
        $keys = $this->pressed(self::NAVIGATE."\n".self::NAVIGATE, '2', ['MENU_STAYS' => 'yes']);

        $this->assertSame('enter', $keys);
        $this->assertSame(1, substr_count(File::get("{$this->folder}/signs"), 'data = '));
        $this->assertSame("told\n", File::get("{$this->folder}/result"));
    }

    public function test_a_question_the_driver_itself_asks_is_left_alone(): void
    {
        $this->assertSame('', $this->pressed(': > "$1/asks"'."\n".self::NAVIGATE, '2'));
        $this->assertFileDoesNotExist("{$this->folder}/signs");
    }

    public function test_an_answer_that_comes_later_is_pressed_on_the_same_menu_alone(): void
    {
        $this->assertSame('down enter', $this->pressed($this->laterAnswer(), 'wait'));
    }

    public function test_an_answer_that_comes_later_is_not_pressed_on_another_menu(): void
    {
        $steps = $this->laterAnswer('MENU_STARTS_AT=3');

        $this->assertSame('', $this->pressed($steps, 'wait'));
        $this->assertFileDoesNotExist("{$this->folder}/result");
    }

    public function test_a_key_of_the_user_since_the_menu_was_sent_leaves_it_to_that_user(): void
    {
        $steps = $this->laterAnswer('touch -t 203001010000 "$1/last-key"');

        $this->assertSame('', $this->pressed($steps, 'wait'));
        $this->assertFileDoesNotExist("{$this->folder}/result");
    }

    public function test_without_a_waiter_the_display_asks_until_the_last_time_and_with_one_it_never_does(): void
    {
        $steps = self::NAVIGATE.<<<'SHELL'

            mkdir -p "$JOURNAL_CHAT_FOLDER/wake.lock"
            echo $$ > "$JOURNAL_CHAT_FOLDER/wake.lock/pid"
            ask_for_menu_answer "$1" yes; [ -e "$1/menu-choice" ] || echo with-waiter >> "$1/result"
            rm "$JOURNAL_CHAT_FOLDER/wake.lock/pid"
            ask_for_menu_answer "$1" no; [ -e "$1/menu-choice" ] || echo waits >> "$1/result"
            ask_for_menu_answer "$1" yes; cut -d' ' -f2 "$1/menu-choice" >> "$1/result"
            SHELL;

        $this->assertSame('', $this->pressed($steps, 'wait'));
        $this->assertSame("with-waiter\nwaits\nperson\n", File::get("{$this->folder}/result"));
    }

    #[TimeLimit(seconds: 30, reason: 'The driver stands still for some checks, and the answer comes with a later sign.')]
    #[TestWith(['claude', 'theme', '3', "took: Blue\n"])]
    #[TestWith(['codex', 'theme', 'escape', "closed\n"])]
    #[TestWith(['claude', 'permission', 'person', ''])]
    public function test_a_menu_in_a_real_terminal_gets_the_answer_of_a_later_sign(
        string $program,
        string $menu,
        string $answer,
        string $result,
    ): void {
        $display = base_path(self::TERMINAL.'/lib/terminal-display.sh');
        $driver = base_path(self::FIXTURES.'/menu-driver.sh');
        $command = "stty rows 20 columns 80; timeout --foreground 18 sh '{$display}' sh '{$driver}' {$menu}";

        Process::env([
            'JOURNAL_BUNDLE' => "{$this->folder}/bundle",
            'JOURNAL_CHAT_FOLDER' => "{$this->folder}/chat",
            'JOURNAL_SCREEN_DRIVER' => $program,
            'JOURNAL_SCREEN_LOOKS' => '1',
            'JOURNAL_SCREEN_SETTLE' => '1',
            'JOURNAL_SCREEN_CHECK_EVERY' => '1',
            'JOURNAL_ORIGIN_FILE' => "{$this->folder}/origin",
            'RESULT' => "{$this->folder}/result",
            'SIGNS' => "{$this->folder}/signs",
            'FIRST_ANSWER' => 'wait',
            'LATER_ANSWER' => $answer,
        ])->timeout(28)->run(['script', '--quiet', '--return', '--command', $command, '/dev/null']);

        $signs = File::get("{$this->folder}/signs");

        $this->assertSame($result, File::exists("{$this->folder}/result") ? File::get("{$this->folder}/result") : '');
        $this->assertSame($answer === 'person', Str::contains($signs, 'Journal-Screen-Question'));
        $this->assertSame($answer !== 'person', Str::contains($signs, ' gone"'));
    }

    /**
     * Shows the menu, takes the step after it was sent, and has the answer come in that names the third line.
     */
    private function laterAnswer(string $step = ':'): string
    {
        return self::NAVIGATE.<<<SHELL

            {$step}
            printf '%s 3\\n' "\$(cat "\$1/menu-waits")" > "\$1/menu-taken"
            take_later_answer "\$1"
            SHELL;
    }

    /**
     * The keys the steps press in the made-up program, each by its name, while the journal gives the answer.
     *
     * @param  string  $steps
     * @param  string  $answer
     * @param  array<string, string>  $settings
     * @return string
     */
    private function pressed(string $steps, string $answer, array $settings = []): string
    {
        $scripts = [
            base_path(self::TERMINAL.'/lib/start-screens.sh'),
            base_path(self::TERMINAL.'/lib/digest.sh'),
            base_path(self::TERMINAL.'/lib/menu-navigator.sh'),
            base_path(self::FIXTURES.'/menu-model.sh'),
        ];
        $sources = implode("\n", array_map(static fn (string $path): string => ". '{$path}'", $scripts));

        $result = Process::env([
            'JOURNAL_BUNDLE' => "{$this->folder}/bundle",
            'JOURNAL_CHAT_FOLDER' => "{$this->folder}/chat",
            'TEST_FOLDER' => $this->folder,
            'ANSWER' => $answer,
            ...$settings,
        ])->run(['sh', '-c', "{$sources}\nexec 3>> \"\$1/keys\"\n{$steps}\nprint_keys \"\$1\"", 'sh', $this->folder]);

        return trim($result->output());
    }
}
