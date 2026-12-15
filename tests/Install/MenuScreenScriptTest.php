<?php

declare(strict_types=1);

namespace Tests\Install;

use App\Engine\Testing\RecordedDocker;
use Override;
use PHPUnit\Framework\TestCase;

/**
 * The menu library's screen between two screens, run for real in a terminal of its own: a held screen stays in place,
 * and a chosen item waits for the next screen with the spinner in front of it.
 */
final class MenuScreenScriptTest extends TestCase
{
    private const string ENTER = "\e[?1049h";

    private const string LEAVE = "\e[?1049l";

    private RecordedDocker|null $docker = null;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->docker?->stop();

        parent::tearDown();
    }

    public function test_a_held_screen_is_entered_and_left_once_for_two_screens(): void
    {
        $sent = $this->sentFor(['HELD' => 'yes']);

        $this->assertSame([1, 1], [substr_count($sent, self::ENTER), substr_count($sent, self::LEAVE)]);
    }

    public function test_screens_that_are_not_held_each_enter_and_leave_the_screen(): void
    {
        $sent = $this->sentFor(['HELD' => 'no']);

        $this->assertSame([2, 2], [substr_count($sent, self::ENTER), substr_count($sent, self::LEAVE)]);
    }

    public function test_a_chosen_item_shows_the_spinner_instead_of_the_cursor_mark(): void
    {
        $docker = $this->world();

        $docker->run($this->script(), [
            'RELEASE' => dirname(__DIR__, 2),
            'STEP' => 'chosen',
        ]);

        $drawn = (string) file_get_contents("{$docker->home}/drawn");

        $this->assertStringContainsString('|', $drawn);
        $this->assertStringNotContainsString('>', $drawn);
    }

    /**
     * What the terminal was sent while two screens ran with these values.
     *
     * @param  array<string, string>  $environment
     * @return string
     */
    private function sentFor(array $environment): string
    {
        $docker = $this->world();

        $docker->run($this->script(), [
            'RELEASE' => dirname(__DIR__, 2),
            'TERM' => 'xterm',
            ...$environment,
        ]);

        return (string) file_get_contents("{$docker->home}/typescript");
    }

    /**
     * The script that runs the screens.
     */
    private function script(): string
    {
        return dirname(__DIR__).'/Fixtures/TerminalMenu/held-screen.sh';
    }

    /**
     * A shell world for the screens.
     */
    private function world(): RecordedDocker
    {
        $this->docker = RecordedDocker::missing();

        return $this->docker;
    }
}
