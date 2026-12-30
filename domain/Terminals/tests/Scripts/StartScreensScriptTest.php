<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Scripts;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * The screens before a driver starts, shown for real by the display with a made-up driver.
 */
#[TestSubject('domain/Terminals/resources/terminal/lib/start-screens.sh')]
final class StartScreensScriptTest extends EngineTestCase
{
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

    /**
     * What became of the made-up driver the display showed; nothing when it still waited at the end.
     */
    private function shown(string $driver, int $timeout = 15): string
    {
        $this->folder = sys_get_temp_dir().'/start-screens-'.Str::random(8);
        $lib = "{$this->folder}/bundle/lib";

        File::ensureDirectoryExists("{$lib}/screens");
        File::ensureDirectoryExists("{$this->folder}/chat");
        File::put("{$this->folder}/origin", "http://journal.test\n");
        File::copy(base_path('domain/Terminals/resources/terminal/lib/screen-text.jq'), "{$lib}/screen-text.jq");
        File::copy(base_path('resources/terminal-drivers/claude/lib/screens/claude.sh'), "{$lib}/screens/claude.sh");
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
            'JOURNAL_ORIGIN_FILE' => "{$this->folder}/origin",
            'RESULT' => "{$this->folder}/result",
            'TOLD' => "{$this->folder}/told",
        ])->timeout(18)->run(['script', '--quiet', '--return', '--command', $command, '/dev/null']);

        return File::exists("{$this->folder}/result") ? File::get("{$this->folder}/result") : '';
    }
}
