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

        $docker->run($this->script(), ['RELEASE' => dirname(__DIR__, 2), 'STEP' => 'chosen']);

        $drawn = (string) file_get_contents("{$docker->home}/drawn");

        $this->assertStringContainsString('|', $drawn);
        $this->assertStringNotContainsString('>', $drawn);
    }

    public function test_enter_on_a_screen_that_only_waits_for_work_chooses_nothing(): void
    {
        $this->assertSame('null', $this->enterOn('wait-for-docker'));
    }

    public function test_enter_on_a_screen_whose_keys_offer_it_goes_on(): void
    {
        $this->assertStringContainsString('choose', $this->enterOn('install'));
    }

    public function test_plain_mode_takes_the_input_each_screen_needs(): void
    {
        $this->assertSame([
            'install' => 'enter',
            'install-location' => 'fields',
            'install-docker' => 'choose',
            'wait-for-docker' => 'wait',
        ], [
            'install' => $this->plainInputTypeOf('install'),
            'install-location' => $this->plainInputTypeOf('install-location'),
            'install-docker' => $this->plainInputTypeOf('install-docker'),
            'wait-for-docker' => $this->plainInputTypeOf('wait-for-docker'),
        ]);
    }

    public function test_the_progress_screen_draws_the_steps_and_the_step_in_hand_with_their_bars(): void
    {
        $docker = $this->world();

        $values = [
            'steps_done' => 1.43,
            'steps_total' => 4,
            'current_step' => 'Downloading',
            'current_done' => 43,
            'current_total' => 100,
            'current_started' => 1000,
            'details_label' => 'hide',
            'details' => [
                [
                    'source' => 'postgres',
                    'text' => 'Pulled',
                ],
            ],
        ];

        $docker->run($this->script(), [
            'RELEASE' => dirname(__DIR__, 2),
            'STEP' => 'draw',
            'SCREEN' => 'install-progress',
            'VALUES' => json_encode($values, JSON_THROW_ON_ERROR),
        ]);

        $drawn = (string) file_get_contents("{$docker->home}/result");

        $this->assertStringContainsString('[#########...............]', $drawn);
        $this->assertStringContainsString('[##########..............]', $drawn);
        $this->assertStringContainsString('43%', $drawn);
        $this->assertStringContainsString('DETAILS', $drawn);
        $this->assertStringContainsString('Pulled', $drawn);
    }

    public function test_a_line_that_marks_a_list_becomes_its_lines_on_the_details_screen(): void
    {
        $docker = $this->world();

        $docker->run($this->script(), [
            'RELEASE' => dirname(__DIR__, 2),
            'STEP' => 'fill',
            'SCREEN' => 'install-details',
            'VALUES' => json_encode([
                'failed_title' => 'Stopped',
                'details' => [
                    'first',
                    'second',
                ],
            ], JSON_THROW_ON_ERROR),
        ]);

        $lines = json_decode((string) file_get_contents("{$docker->home}/result"), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame(['first', 'second'], $lines);
    }

    /**
     * How plain mode answers the installer's screen of that name.
     */
    private function plainInputTypeOf(string $screen): string
    {
        $docker = $this->world();

        $docker->run($this->script(), ['RELEASE' => dirname(__DIR__, 2), 'STEP' => 'input', 'SCREEN' => $screen]);

        return trim((string) file_get_contents("{$docker->home}/result"));
    }

    /**
     * What pressing Enter on the installer's screen of that name gives back.
     */
    private function enterOn(string $screen): string
    {
        $docker = $this->world();

        $docker->run($this->script(), ['RELEASE' => dirname(__DIR__, 2), 'STEP' => 'enter', 'SCREEN' => $screen]);

        return trim((string) file_get_contents("{$docker->home}/result"));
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

        $docker->run($this->script(), ['RELEASE' => dirname(__DIR__, 2), 'TERM' => 'xterm', ...$environment]);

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
