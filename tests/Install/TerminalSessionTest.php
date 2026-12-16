<?php

declare(strict_types=1);

namespace Tests\Install;

use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Tests\Support\Terminal\TerminalSession;

/**
 * The bridge the end-to-end screen tests stand on: a real screen of the menu library in a real terminal, driven by
 * keys the test presses and read back as the lines a person sees.
 */
#[EngineTest(TerminalSession::class)]
final class TerminalSessionTest extends EngineTestCase
{
    public function test_the_welcome_screen_draws_and_esc_leaves_it(): void
    {
        $home = sys_get_temp_dir().'/terminal-session-'.bin2hex(random_bytes(4));

        mkdir($home);

        $session = new TerminalSession('sh '.dirname(__DIR__).'/Fixtures/TerminalMenu/show-screen.sh', [
            'HOME' => $home,
            'PATH' => (string) getenv('PATH'),
            'RELEASE' => dirname(__DIR__, 2),
            'SCREEN' => 'install',
        ]);

        $screenFile = dirname(__DIR__, 2).'/installer/menus/install.json';
        $title = json_decode((string) file_get_contents($screenFile), true, flags: JSON_THROW_ON_ERROR)['title'];
        $lines = $session->waitFor($title)->lines();

        $session->press('escape');

        $exitCode = $session->waitForExit();

        $session->close();

        $this->assertContains($title, array_map(trim(...), $lines), implode("\n", $lines));
        $this->assertSame(130, $exitCode);
    }
}
