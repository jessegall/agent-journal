<?php

declare(strict_types=1);

namespace Tests\Install;

use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\Terminal\TerminalSession;

/**
 * The bridge the end-to-end screen tests stand on: a real screen of the menu library in a real terminal, driven by
 * keys the test presses and read back as the lines a user sees.
 */
#[TestSubject(TerminalSession::class)]
final class TerminalSessionTest extends EngineTestCase
{
    public function test_the_welcome_screen_draws_and_esc_leaves_it(): void
    {
        $session = $this->openScreen($this->newHome());
        $title = self::title();
        $lines = $session->waitFor($title)->lines();

        $session->press('escape');

        $exitCode = $session->waitForExit();

        $session->close();

        $this->assertContains($title, array_map(trim(...), $lines), implode("\n", $lines));
        $this->assertSame(130, $exitCode);
    }

    /**
     * @param  string  $sequence  sent for a click on its window, a click beside it, or the place of the cursor
     */
    #[TestWith(["\e[I"])]
    #[TestWith(["\e[O"])]
    #[TestWith(["\e[12;40R"])]
    public function test_what_a_terminal_sends_by_itself_presses_no_key(string $sequence): void
    {
        $session = $this->openScreen($this->newHome());

        $session->waitFor(self::title());
        $session->press($sequence);
        $session->press('enter');

        $exitCode = $session->waitForExit();

        $session->close();

        $this->assertSame(0, $exitCode);
    }

    public function test_a_screen_whose_terminal_is_closed_leaves_no_program_behind(): void
    {
        $home = $this->newHome();
        $session = $this->openScreen($home);

        $session->waitFor(self::title());

        $program = trim((string) file_get_contents("{$home}/program"));

        $this->assertFileExists("/proc/{$program}");

        $session->close();

        for ($tries = 0; $tries < 30 && file_exists("/proc/{$program}"); $tries++) {
            usleep(50_000);
        }

        $this->assertFileDoesNotExist("/proc/{$program}");
    }

    /**
     * A folder for one terminal.
     */
    private function newHome(): string
    {
        $home = sys_get_temp_dir().'/terminal-session-'.bin2hex(random_bytes(4));

        mkdir($home);

        return $home;
    }

    /**
     * Opens the first screen of the installer in a terminal, which writes the number of its program in the folder.
     */
    private function openScreen(string $home): TerminalSession
    {
        $script = dirname(__DIR__).'/Fixtures/TerminalMenu/show-screen.sh';

        return new TerminalSession("sh -c 'echo \$\$ > \"\$HOME/program\"; exec sh {$script}'", [
            'HOME' => $home,
            'PATH' => (string) getenv('PATH'),
            'RELEASE' => dirname(__DIR__, 2),
            'SCREEN' => 'install',
        ]);
    }

    /**
     * The title of that screen.
     */
    private static function title(): string
    {
        $screenFile = dirname(__DIR__, 2).'/installer/menus/install.json';

        return json_decode((string) file_get_contents($screenFile), true, flags: JSON_THROW_ON_ERROR)['title'];
    }
}
