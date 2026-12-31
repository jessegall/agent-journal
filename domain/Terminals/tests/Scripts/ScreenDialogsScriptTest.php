<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Scripts;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The dialogs of the drivers: what is pressed on recordings of their real screens, and what switches one off.
 */
#[TestSubject('domain/Terminals/resources/terminal/lib/screen-answer.jq')]
final class ScreenDialogsScriptTest extends EngineTestCase
{
    private const string TERMINAL = 'domain/Terminals/resources/terminal';

    #[TestWith(['claude-switch-model', 'enter'])]
    #[TestWith(['claude-effort', 'enter'])]
    #[TestWith(['claude-development-channel', 'enter'])]
    #[TestWith(['claude-onboarding', ''])]
    #[TestWith(['claude-folder-trust', ''])]
    #[TestWith(['claude-bypass-warning', ''])]
    #[TestWith(['claude-settings-error', ''])]
    #[TestWith(['codex-folder-trust', ''])]
    #[TestWith(['codex-hooks-review', ''])]
    #[TestWith(['codex-sign-in', ''])]
    public function test_a_real_screen_is_answered_or_left_to_the_user(string $recording, string $pressed): void
    {
        $screen = $this->screenOf($recording);

        $this->assertSame($pressed, $this->pressed(strtok($recording, '-'), $screen));
        $this->assertTrue($this->waitsForUser($screen), 'a screen left alone is told to the chat');
    }

    #[TestWith(['cached for the current effort level', 'kept for the current effort level', 'enter'])]
    #[TestWith(['Change effort level?', "Change effort level?\nA line that is new in this version.", 'enter'])]
    #[TestWith(["❯ 1. Yes, switch to low\n2. No, go back", "❯ 1. No, go back\n2. Yes, switch to low", 'down'])]
    #[TestWith(['Change effort level?', 'Do you want to change the effort level?', ''])]
    #[TestWith(["Change effort level?\n", "Change effort level? Switch model for the current model?\n", ''])]
    #[TestWith(['enter to confirm · esc to cancel', "enter to confirm · esc to cancel\n❯ \n? for shortcuts", ''])]
    public function test_a_screen_is_known_by_likeness_and_left_alone_when_that_is_not_clear(
        string $from,
        string $to,
        string $pressed,
    ): void {
        $screen = str_replace($from, $to, $this->screenOf('claude-effort'));

        $this->assertSame($pressed, $this->pressed('claude', $screen));
    }

    public function test_a_list_that_asks_to_select_is_left_to_the_user_however_alike_it_is(): void
    {
        $screen = str_replace('enter to confirm', 'Enter to select', $this->screenOf('claude-effort'));

        $this->assertStringContainsString('Enter to select', $screen);
        $this->assertSame('', $this->pressed('claude', $screen));
    }

    public function test_a_menu_quoted_above_the_question_of_the_screen_is_not_counted(): void
    {
        $quoted = "Change effort level? Yes, switch to low\n▔▔▔▔\nAccept the new terms?\n❯ No\nYes\nenter to confirm";

        $this->assertSame('', $this->pressed('claude', $quoted));
    }

    #[DataProvider('programs')]
    public function test_each_dialog_switched_off_is_switched_off_by_the_files_the_driver_gets(string $program): void
    {
        $off = array_filter($this->table($program), static fn (array $dialog): bool => isset($dialog['by']));

        $this->assertNotSame([], $off);

        foreach ($off as $dialog) {
            $this->assertStringContainsString($dialog['by'], File::get(base_path($dialog['in'])), $dialog['name']);
        }
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function programs(): iterable
    {
        yield 'Claude Code' => ['claude'];
        yield 'Codex' => ['codex'];
    }

    /**
     * @param  string  $program
     * @return list<array{name: string, by?: string, in: string}>
     */
    private function table(string $program): array
    {
        return File::json(base_path(self::TERMINAL."/screens/{$program}.json"))['dialogs'];
    }

    /**
     * The lines a terminal of 30 rows shows from what the program wrote.
     */
    private function screenOf(string $recording): string
    {
        $written = File::get(base_path("tests/Fixtures/Terminals/screens/{$recording}.raw"));
        $reader = base_path(self::TERMINAL.'/lib/screen-text.jq');

        return rtrim(Process::input($written)->run(['jq', '-Rrs', '--argjson', 'rows', '30', '-f', $reader])->output());
    }

    /**
     * @param  string  $program
     * @param  string  $screen
     * @return string
     */
    private function pressed(string $program, string $screen): string
    {
        return trim(Process::input($screen)->run([
            'jq', '-Rrs',
            '--slurpfile', 'table', base_path(self::TERMINAL."/screens/{$program}.json"),
            '-f', base_path(self::TERMINAL.'/lib/screen-answer.jq'),
        ])->output());
    }

    /**
     * @param  string  $screen
     * @return bool
     */
    private function waitsForUser(string $screen): bool
    {
        $watch = base_path(self::TERMINAL.'/lib/start-screens.sh');

        return Process::run(['sh', '-c', '. "$1"; waits_for_user /nowhere "$2"', 'sh', $watch, $screen])->successful();
    }
}
