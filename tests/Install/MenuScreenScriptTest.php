<?php

declare(strict_types=1);

namespace Tests\Install;

use App\Engine\Testing\RecordedDocker;
use App\Http\TerminalMenus\Actions\Cancel;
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

    public function test_a_held_interaction_keeps_one_screen_through_a_slow_reply(): void
    {
        $sent = $this->sentFor(['STEP' => 'held']);

        $this->assertSame([1, 1], [substr_count($sent, self::ENTER), substr_count($sent, self::LEAVE)]);
    }

    public function test_a_held_interaction_gives_the_screen_back_when_it_stops_the_script(): void
    {
        $sent = $this->sentFor(['STEP' => 'stopped']);

        $this->assertSame([1, 1], [substr_count($sent, self::ENTER), substr_count($sent, self::LEAVE)]);
        $this->assertGreaterThan(strrpos($sent, self::ENTER), strrpos($sent, self::LEAVE));
    }

    public function test_a_long_item_is_cut_within_its_column_before_its_detail(): void
    {
        $drawn = $this->drawnAt(80, 6, [self::item('a', str_repeat('label ', 20), 'Running')], 'a');

        $longLine = array_values(array_filter($drawn, static fn (string $line): bool => str_contains($line, 'Running')))[0];

        $this->assertStringContainsString('~', $longLine);
        $this->assertLessThan(strpos($longLine, 'Running'), strrpos($longLine, '~'));
    }

    public function test_a_short_small_window_keeps_the_focused_item_its_detail_and_the_keys(): void
    {
        $items = array_map(static fn (int $at): array => self::item("i{$at}", "Item {$at}", 'On'), range(0, 9));

        $drawn = implode("\n", $this->drawnAt(50, 14, $items, 'i9'));

        $focused = $items[9]['label'];
        $above = $items[7]['label'];

        $this->assertStringContainsString($focused, $drawn);
        $this->assertStringContainsString('above', $drawn);
        $this->assertStringContainsString('Back', $drawn);
        $this->assertStringNotContainsString($above, $drawn);
    }

    public function test_a_screen_24_lines_high_with_20_log_lines_keeps_its_key_line_and_the_newest_lines(): void
    {
        $lines = array_map(static fn (int $at): array => ['source' => 'docker', 'text' => "line {$at}"], range(1, 20));
        $screen = [
            'screen' => [
                'sections' => [
                    ['type' => 'header', 'title' => 'Installing', 'line' => null],
                    ['type' => 'details', 'title' => 'Last lines', 'lines' => $lines],
                    ['type' => 'keys', 'keys' => [['key' => 'Esc', 'label' => 'back']]],
                ],
            ],
            'focus' => null,
        ];

        $drawn = $this->drawnScreen(80, 24, $screen);
        $newest = $lines[19]['text'];

        $this->assertStringContainsString('Esc', $drawn);
        $this->assertStringContainsString($newest, $drawn);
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

    public function test_enter_on_a_question_before_a_deletion_keeps_everything(): void
    {
        $result = json_decode($this->enterOn('install-start-over'), true);

        $this->assertSame('keep', $result['key']);
        $this->assertSame(new Cancel()->name(), $result['on_select']['type']);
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
     * The lines of a screen with a header, the list of items and Back, drawn at the width and height with the focus.
     *
     * @param  int  $width
     * @param  int  $height
     * @param  list<array<string, string|null>>  $items
     * @param  string  $focus
     * @return list<string>
     */
    private function drawnAt(int $width, int $height, array $items, string $focus): array
    {
        $screen = [
            'screen' => [
                'sections' => [
                    ['type' => 'header', 'title' => 'Chats', 'line' => null],
                    ['type' => 'list', 'key' => 'list', 'items' => $items],
                    ['type' => 'keys', 'keys' => [['key' => 'Esc', 'label' => 'Back']]],
                ],
            ],
            'focus' => $focus,
        ];

        $docker = $this->world();
        $screenJson = (string) json_encode($screen);

        $docker->run($this->script(), [
            'RELEASE' => dirname(__DIR__, 2),
            'STEP' => 'sized',
            'WIDTH' => (string) $width,
            'HEIGHT' => (string) $height,
            'SCREEN_JSON' => $screenJson,
        ]);

        return explode("\n", (string) file_get_contents("{$docker->home}/result"));
    }

    /**
     * A screen drawn without colour at the width and height.
     *
     * @param  int  $width
     * @param  int  $height
     * @param  array<string, mixed>  $screen
     * @return string
     */
    private function drawnScreen(int $width, int $height, array $screen): string
    {
        $docker = $this->world();
        $screenJson = (string) json_encode($screen);

        $docker->run($this->script(), [
            'RELEASE' => dirname(__DIR__, 2),
            'STEP' => 'sized',
            'WIDTH' => (string) $width,
            'HEIGHT' => (string) $height,
            'SCREEN_JSON' => $screenJson,
        ]);

        return (string) file_get_contents("{$docker->home}/result");
    }

    /**
     * An item of a list with its label and the detail at its right edge.
     *
     * @return array<string, string|null>
     */
    private static function item(string $key, string $label, string $detail): array
    {
        return [
            'key' => $key,
            'label' => $label,
            'line' => null,
            'markLabel' => $detail,
        ];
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
