<?php

declare(strict_types=1);

namespace Tests\Install;

use App\Http\TerminalMenus\Actions\MenuAction;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordedDocker;

/**
 * The menu library's screen between two screens, run for real in a terminal of its own: a held screen stays in place,
 * and a chosen item waits for the next screen with the spinner in front of it.
 */
#[TestSubject('resources/terminal/lib/menu.sh')]
final class MenuScreenScriptTest extends EngineTestCase
{
    /**
     * The line a pulled image shows as in the details of a step.
     */
    private const string IMAGE_PULLED = 'Image pulled';

    /**
     * A line longer than the slim column, which breaks where the column ends.
     */
    private const string STEPS_LINE = 'Steps of the install run one after another, and each shows how far it came while it runs here.';

    private const string ENTER = "\e[?1049h";

    private const string LEAVE = "\e[?1049l";

    /**
     * The folder and the address the installer's location screen is filled with.
     *
     * @var array<string, string>
     */
    private const array LOCATION = [
        'folder' => '/srv/journal',
        'address' => 'localhost:8080',
    ];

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

    public function test_the_shared_menu_draws_and_stays_open_without_a_screen_request_handler(): void
    {
        $docker = $this->world();

        $docker->run($this->script(), [
            'RELEASE' => dirname(__DIR__, 2),
            'STEP' => 'without-handler',
            'SCREEN' => 'install',
            'VALUES' => '{}',
        ]);

        $drawn = (string) file_get_contents("{$docker->home}/result");
        $status = trim((string) file_get_contents("{$docker->home}/status"));

        $this->assertNotSame('', trim($drawn));
        $this->assertSame('3', $status);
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

    public function test_the_next_step_stops_the_spinner_also_when_it_keeps_a_work_folder_of_its_own(): void
    {
        $this->sentFor(['STEP' => 'handed']);

        $result = trim((string) file_get_contents("{$this->docker?->home}/result"));

        $this->assertSame('ended', $result);
    }

    public function test_a_long_item_is_cut_within_its_column_before_its_detail(): void
    {
        $drawn = $this->drawnAt(80, 6, [self::item('a', str_repeat('label ', 20), 'Running')], 'a');

        $longLine = array_values(array_filter($drawn, str_contains(?, 'Running')))[0];

        $this->assertStringContainsString('~', $longLine);
        $this->assertLessThan(strpos($longLine, 'Running'), strrpos($longLine, '~'));
    }

    public function test_options_with_a_line_below_stand_apart_with_an_empty_row_between_them(): void
    {
        $items = [
            [
                'key' => 'first',
                'label' => 'First',
                'line' => 'Under first',
                'detail' => null,
            ],
            [
                'key' => 'second',
                'label' => 'Second',
                'line' => 'Under second',
                'detail' => null,
            ],
        ];

        $list = [
            'type' => 'list',
            'key' => 'list',
            'isChoosable' => true,
            'hasLinesBelow' => true,
            'items' => $items,
        ];

        $screen = [
            'screen' => ['sections' => [$list]],
            'focus' => 'first',
        ];

        $drawn = array_map(trim(...), explode("\n", $this->drawnScreen(60, 12, $screen)));
        $firstLine = array_search('Under first', $drawn, true);

        $this->assertIsInt($firstLine);
        $this->assertSame('', $drawn[$firstLine + 1]);
        $this->assertStringContainsString('Second', $drawn[$firstLine + 2]);
    }

    public function test_a_long_line_below_an_option_wraps_whole_instead_of_being_cut(): void
    {
        $line = str_repeat('word ', 20);

        $items = [[
            'key' => 'only',
            'label' => 'Only',
            'line' => $line,
            'detail' => null,
        ]];

        $list = [
            'type' => 'list',
            'key' => 'list',
            'isChoosable' => true,
            'hasLinesBelow' => true,
            'items' => $items,
        ];

        $screen = [
            'screen' => ['sections' => [$list]],
            'focus' => 'only',
        ];

        $drawn = $this->drawnScreen(80, 12, $screen);
        $wordLines = array_filter(explode("\n", $drawn), str_contains(?, 'word'));

        $this->assertStringNotContainsString('~', $drawn);
        $this->assertCount(2, $wordLines);
        $this->assertSame(20, substr_count($drawn, 'word'));
    }

    public function test_a_boxed_note_stands_in_a_frame_and_shows_a_field_as_it_is_typed(): void
    {
        $note = [
            'type' => 'text',
            'look' => 'boxed',
            'lines' => ['Point your proxy at {field.address}.'],
        ];

        $field = [
            'type' => 'field',
            'field' => [
                'name' => 'address',
                'label' => 'Web address',
                'value' => '203.0.113.7:8080',
            ],
        ];

        $screen = [
            'screen' => ['sections' => [$note, $field]],
            'focus' => 'address',
        ];

        $drawn = $this->drawnScreen(80, 14, $screen);
        $noteLine = array_values(array_filter(explode("\n", $drawn), str_contains(?, 'proxy')))[0];

        $this->assertMatchesRegularExpression('/^\s*[|│]/u', $noteLine);
        $this->assertStringContainsString('203.0.113.7:8080.', $drawn);
        $this->assertStringNotContainsString('{field.address}', $drawn);
    }

    public function test_a_boxed_note_without_lines_draws_nothing(): void
    {
        $note = [
            'type' => 'text',
            'look' => 'boxed',
            'lines' => [],
        ];

        $field = [
            'type' => 'field',
            'field' => [
                'name' => 'folder',
                'label' => 'Folder',
                'value' => '/srv',
            ],
        ];

        $screen = [
            'screen' => ['sections' => [$note, $field]],
            'focus' => 'folder',
        ];

        $drawn = $this->drawnScreen(80, 14, $screen);

        $this->assertStringNotContainsString('+---', $drawn);
        $this->assertStringNotContainsString('╭', $drawn);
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

    public function test_a_scrolled_list_says_which_of_its_items_show_and_draws_its_scroll_bar(): void
    {
        $items = array_map(static fn (int $at): array => self::item("i{$at}", "Item {$at}", 'On'), range(0, 9));

        $drawn = implode("\n", $this->drawnAt(70, 14, $items, 'i9'));

        $this->assertMatchesRegularExpression('/\b\d+-10 of 10\b/', $drawn);
        $this->assertStringContainsString('#', $drawn);
        $this->assertStringContainsString('|', $drawn);
    }

    public function test_a_focused_button_stands_in_brackets_after_the_cursor_in_plain_characters(): void
    {
        $screen = [
            'screen' => [
                'sections' => [
                    [
                        'type' => 'header',
                        'title' => 'Send files',
                        'line' => null,
                    ],
                    [
                        'type' => 'button',
                        'key' => 'move',
                        'label' => 'Send 1 file',
                        'onSelect' => [],
                    ],
                ],
            ],
            'focus' => 'move',
            'values' => [],
        ];

        $drawn = $this->drawnScreen(70, 14, $screen);

        $this->assertMatchesRegularExpression('/>.*\[ Send 1 file \]/', $drawn);
    }

    public function test_the_spinner_of_a_running_row_turns_slowly_and_that_of_a_finished_one_not(): void
    {
        $turns = fn (string $mark): string => $this->spinnerTurns([
            'screen' => [
                'sections' => [
                    [
                        'type' => 'list',
                        'items' => [
                            [
                                'key' => 'space',
                                'label' => 'Disk space',
                                'mark' => $mark,
                            ],
                        ],
                    ],
                ],
            ],
        ]);

        $this->assertSame('slowly', $turns('running'));
        $this->assertSame('no', $turns('done'));
    }

    public function test_a_row_of_steps_keeps_its_spinner_turning_while_one_of_them_runs(): void
    {
        $turns = fn (string $state): string => $this->spinnerTurns([
            'screen' => [
                'sections' => [
                    [
                        'type' => 'steps',
                        'steps' => [
                            [
                                'label' => 'Preparing',
                                'state' => 'Done',
                            ],
                            [
                                'label' => 'Building',
                                'state' => $state,
                            ],
                        ],
                    ],
                ],
            ],
        ]);

        $this->assertSame('yes', $turns('Running'));
        $this->assertSame('no', $turns('Waiting'));
    }

    public function test_in_16_colours_on_a_light_background_the_text_is_black_and_on_dark_white(): void
    {
        $light = $this->drawnInColours('light');
        $dark = $this->drawnInColours('dark');

        $this->assertStringContainsString("\e[0;30;1m", $light);
        $this->assertStringContainsString("\e[0;37;1m", $dark);
    }

    public function test_a_screen_24_lines_high_with_20_log_lines_keeps_its_key_line_and_the_newest_lines(): void
    {
        $lines = array_map(static fn (int $at): array => [
            'source' => 'docker',
            'text' => "line {$at}",
        ], range(1, 20));

        $screen = [
            'screen' => [
                'sections' => [
                    [
                        'type' => 'header',
                        'title' => 'Installing',
                        'line' => null,
                    ],
                    [
                        'type' => 'details',
                        'title' => 'Last lines',
                        'lines' => $lines,
                    ],
                    [
                        'type' => 'keys',
                        'keys' => [
                            [
                                'key' => 'Esc',
                                'label' => 'back',
                            ],
                        ],
                    ],
                ],
            ],
            'focus' => null,
        ];

        $drawn = $this->drawnScreen(80, 24, $screen);
        $newest = $lines[19]['text'];

        $this->assertStringContainsString('Esc', $drawn);
        $this->assertStringContainsString($newest, $drawn);
    }

    public function test_open_details_of_a_fixed_height_draw_the_same_height_with_none_a_few_or_many_lines(): void
    {
        $heights = array_map($this->heightWithDetailLines(...), [0, 3, 30]);

        $this->assertSame([$heights[0], $heights[0], $heights[0]], $heights);
    }

    public function test_closed_details_draw_no_title_and_the_text_keeps_its_width_open_or_closed(): void
    {
        $closed = explode("\n", $this->drawnScreen(140, 40, self::detailsScreen()));

        $open = explode("\n", $this->drawnScreen(140, 40, self::detailsScreen([[
            'source' => 'docker',
            'text' => self::IMAGE_PULLED,
        ]])));

        $longLine = static fn (array $drawn): array => array_values(array_filter($drawn, str_contains(?, 'Steps')));

        $this->assertSame([], array_values(array_filter($closed, str_contains(?, 'DETAILS'))));
        $this->assertNotSame([], array_values(array_filter($open, str_contains(?, 'DETAILS'))));
        $this->assertSame($longLine($closed), $longLine($open));
    }

    /**
     * A screen with a line of text, and details that are closed (no lines) or open (a list of lines).
     *
     * @param  list<array<string, string>>|null  $lines
     * @return array<string, mixed>
     */
    private static function detailsScreen(array|null $lines = null): array
    {
        return [
            'screen' => [
                'sections' => [
                    [
                        'type' => 'header',
                        'title' => 'Installing',
                        'line' => null,
                    ],
                    [
                        'type' => 'text',
                        'lines' => [self::STEPS_LINE],
                    ],
                    [
                        'type' => 'details',
                        'title' => 'Details',
                        'lines' => $lines,
                        'height' => 10,
                    ],
                ],
            ],
            'focus' => null,
        ];
    }

    /**
     * How many lines lie between the title and the key line of a screen whose open details of height 10 hold the count of lines.
     */
    private function heightWithDetailLines(int $count): int
    {
        $lines = array_map(static fn (int $at): array => [
            'source' => 'docker',
            'text' => "line {$at}",
        ], range(1, $count));

        $lines = $count === 0 ? [] : $lines;

        $screen = [
            'screen' => [
                'sections' => [
                    [
                        'type' => 'header',
                        'title' => 'Installing',
                        'line' => null,
                    ],
                    [
                        'type' => 'details',
                        'title' => 'Details',
                        'lines' => $lines,
                        'height' => 10,
                    ],
                    [
                        'type' => 'keys',
                        'keys' => [
                            [
                                'key' => 'D',
                                'label' => 'hide details',
                            ],
                        ],
                    ],
                ],
            ],
            'focus' => null,
        ];

        $drawn = explode("\n", $this->drawnScreen(80, 40, $screen));
        $titleLines = array_keys(array_filter($drawn, str_contains(?, 'Installing')));
        $keyLines = array_keys(array_filter($drawn, str_contains(?, 'hide details')));

        return $keyLines[0] - $titleLines[0];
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

    public function test_a_pressed_button_waits_with_the_loading_text_in_place_of_its_buttons_and_keys(): void
    {
        $screen = json_decode((string) file_get_contents(dirname(__DIR__, 2).'/resources/terminal/browser/open-page.json'), true);

        $waiting = $this->drawnScreen(80, 24, [
            'screen' => $screen,
            'focus' => 'open',
            'pending' => true,
        ]);

        $shown = $this->drawnScreen(80, 24, [
            'screen' => $screen,
            'focus' => 'open',
        ]);

        $this->assertStringContainsString(__('core.terminal_menus.waiting_text'), $waiting);
        $this->assertStringNotContainsString('Open ]', $waiting);
        $this->assertStringContainsString('Open ]', $shown);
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
        $this->assertSame(MenuAction::cancel()->name(), $result['on_select']['type']);
    }

    public function test_plain_mode_takes_the_input_each_screen_needs(): void
    {
        $this->assertSame([
            'install' => 'enter',
            'install-location' => 'fields',
            'install-docker' => 'choose',
            'wait-for-docker' => 'wait',
            'install-progress' => 'wait',
            'install-requirements' => 'enter',
        ], [
            'install' => $this->plainInputTypeOf('install'),
            'install-location' => $this->plainInputTypeOf('install-location'),
            'install-docker' => $this->plainInputTypeOf('install-docker'),
            'wait-for-docker' => $this->plainInputTypeOf('wait-for-docker'),
            'install-progress' => $this->plainInputTypeOf('install-progress'),
            'install-requirements' => $this->plainInputTypeOf('install-requirements'),
        ]);
    }

    #[TestWith([43, 100, 30, 'Building · 40%'])]
    #[TestWith([49, 100, 30, 'Building · 40%'])]
    #[TestWith([100, 100, 59, 'Building · 100%'])]
    #[TestWith([43, 100, 300, 'Building · 40% · 5 min'])]
    #[TestWith([0, null, 3_900, 'Building · 1 h 5 min'])]
    public function test_plain_mode_writes_the_work_as_its_step_its_tens_of_percents_and_its_minutes(
        int $done,
        int|null $total,
        int $seconds,
        string $line,
    ): void {
        $docker = $this->world();

        $docker->run($this->script(), [
            'RELEASE' => dirname(__DIR__, 2),
            'STEP' => 'plain',
            'PART' => 'work',
            'NOW' => (string) (1_000 + $seconds),
            'SCREEN' => 'install-progress',
            'VALUES' => json_encode([
                'current_step' => 'Building',
                'current_done' => $done,
                'current_total' => $total,
                'current_started' => 1_000,
            ], JSON_THROW_ON_ERROR),
        ]);

        $this->assertSame($line, trim((string) file_get_contents("{$docker->home}/result")));
    }

    public function test_plain_mode_asks_before_a_journal_is_replaced_and_keep_it_cancels(): void
    {
        $this->assertSame('choose', $this->plainInputTypeOf('install-replace'));
        $this->assertSame([
            '/srv/journal',
            'Replace this journal?',
            __('core.terminal_menus.offline.replace_install_menu.deleted'),
            '1. '.__('core.terminal_menus.offline.replace_install_menu.keep'),
            '2. '.__('core.terminal_menus.offline.replace_install_menu.replace'),
        ], $this->plainLinesOf('install-replace', ['existing_folder' => '/srv/journal']));

        $this->assertSame('1', $this->plainAnswerOn('install-replace', '1'));
        $this->assertSame('0', $this->plainAnswerOn('install-replace', '2'));
        $this->assertSame('1', $this->plainAnswerOn('install-replace', ''));
    }

    public function test_plain_lines_keep_each_notice_with_its_sign_and_each_step_as_a_line(): void
    {
        $docker = $this->world();

        $docker->run($this->script(), [
            'RELEASE' => dirname(__DIR__, 2),
            'STEP' => 'plain',
            'SCREEN' => 'install-failure',
            'VALUES' => json_encode([
                'failed_title' => 'Downloading stopped',
                'failed_text' => 'Unreachable',
                'failed_hint' => 'Online?',
                'details' => [],
            ], JSON_THROW_ON_ERROR),
        ]);

        $lines = explode("\n", trim((string) file_get_contents("{$docker->home}/result")));

        $this->assertContains('[!] Unreachable', $lines);
        $this->assertContains(str_repeat(' ', 4).'Online?', $lines);

        $failure = json_decode((string) file_get_contents(dirname(__DIR__, 2).'/installer/menus/install-failure.json'), true);
        $retry = array_values(array_filter($failure['sections'], static fn (array $section): bool => $section['type'] === 'list'))[0]['items'][0]['label'];

        $this->assertContains("1. {$retry}", $lines);
    }

    public function test_the_progress_screen_draws_the_steps_in_a_row_and_the_step_in_hand_with_its_bar(): void
    {
        $docker = $this->world();

        $values = [
            'step_preparing' => 'Done',
            'step_downloading' => 'Running',
            'step_installing' => 'Waiting',
            'step_database' => 'Waiting',
            'current_step' => 'Building',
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

        $drawn = self::withoutColours((string) file_get_contents("{$docker->home}/result"));

        $this->assertMatchesRegularExpression('/\[x\]\s+Preparing\s+>\s+Building\s+\[ \]\s+Installing\s+\[ \]\s+Starting/', $drawn);
        $this->assertMatchesRegularExpression('/Starting *\n *\n *\n[^\n]*43%/', $drawn);
        $this->assertMatchesRegularExpression('/43% *\n *\n *\n *DETAILS/', $drawn);
        $this->assertStringNotContainsString('~', $drawn);
        $this->assertStringContainsString('[##########..............]', $drawn);
        $this->assertStringContainsString('43%', $drawn);
        $this->assertStringContainsString('DETAILS', $drawn);
        $this->assertStringContainsString('Pulled', $drawn);
    }

    public function test_without_colour_a_unicode_terminal_keeps_its_signs_and_bars(): void
    {
        $docker = $this->world();

        $values = [
            'step_preparing' => 'Done',
            'step_downloading' => 'Done',
            'step_installing' => 'Running',
            'step_database' => 'Waiting',
            'current_step' => 'Installing',
            'current_done' => 1,
            'current_total' => 2,
            'current_started' => 1000,
        ];

        $docker->run($this->script(), [
            'RELEASE' => dirname(__DIR__, 2),
            'STEP' => 'draw',
            'SCREEN' => 'install-progress',
            'GLYPHS' => 'unicode',
            'VALUES' => json_encode($values, JSON_THROW_ON_ERROR),
        ]);

        $drawn = self::withoutColours((string) file_get_contents("{$docker->home}/result"));

        $this->assertMatchesRegularExpression("/\u{25CF}\\s+Preparing\\s+\u{25CF}\\s+Building\\s+\\S\\s+Installing\\s+\u{25CB}\\s+Starting/u", $drawn);
        $this->assertStringContainsString("\u{2588}\u{2591}", $drawn);
        $this->assertStringNotContainsString('[#', $drawn);
    }

    public function test_a_line_that_marks_a_list_becomes_its_lines_in_the_failure_details(): void
    {
        $docker = $this->world();

        $docker->run($this->script(), [
            'RELEASE' => dirname(__DIR__, 2),
            'STEP' => 'fill',
            'SCREEN' => 'install-failure',
            'VALUES' => json_encode([
                'failed_title' => 'Stopped',
                'details' => ['first', 'second'],
            ], JSON_THROW_ON_ERROR),
        ]);

        $lines = json_decode((string) file_get_contents("{$docker->home}/result"), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame(['first', 'second'], $lines);
    }

    public function test_the_details_give_each_line_its_source_and_keep_its_words_whole(): void
    {
        $docker = $this->world();

        $log = <<<LOG
             Image journal-fake-web Pulled\x20

            #2 [web 2/2] RUN make
            #1 [internal] load build definition from Dockerfile
            \e[32mFROM alpine \u{2713} fertig\e[0m
            LOG;

        $docker->run($this->script(), [
            'RELEASE' => dirname(__DIR__, 2),
            'STEP' => 'details',
            'LOG_TEXT' => $log,
        ]);

        $lines = json_decode((string) file_get_contents("{$docker->home}/result"), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame([
            [
                'source' => 'web',
                'text' => self::IMAGE_PULLED,
            ],
            [
                'source' => 'web',
                'text' => 'RUN make',
            ],
            [
                'source' => 'build',
                'text' => 'load build definition from Dockerfile',
            ],
            [
                'source' => '',
                'text' => "FROM alpine \u{2713} fertig",
            ],
        ], $lines);
    }

    public function test_ctrl_u_clears_the_field_the_cursor_stands_on(): void
    {
        $state = $this->pressedOn('install-location', ['ctrl+u']);

        $this->assertSame(['folder', ''], [$state['focus'], $state['values']['folder']]);
    }

    public function test_backspace_deletes_the_last_character_of_the_field(): void
    {
        $state = $this->pressedOn('install-location', ['backspace']);

        $this->assertSame(substr(self::LOCATION['folder'], 0, -1), $state['values']['folder']);
    }

    public function test_left_and_right_move_the_cursor_and_typing_and_backspace_act_at_it(): void
    {
        $state = $this->pressedOn('install-location', [
            'ctrl+u',
            'text:abcd',
            'left',
            'left',
            'backspace',
            'text:X',
            'right',
            'right',
            'right',
            'text:Y',
        ]);

        $this->assertSame('aXcdY', $state['values']['folder']);
    }

    public function test_tab_moves_the_cursor_to_the_next_field(): void
    {
        $state = $this->pressedOn('install-location', ['tab']);

        $this->assertSame('address', $state['focus']);
    }

    public function test_left_and_right_move_between_the_buttons_of_a_question(): void
    {
        $first = $this->pressedOn('install-replace', [])['focus'];
        $right = $this->pressedOn('install-replace', ['right'])['focus'];
        $back = $this->pressedOn('install-replace', ['right', 'left'])['focus'];

        $this->assertNotSame($first, $right);
        $this->assertSame($first, $back);
    }

    public function test_typed_text_goes_into_the_field_the_cursor_stands_on(): void
    {
        $state = $this->pressedOn('install-location', ['ctrl+u', 'text:a', 'paste:bc']);

        $this->assertSame('abc', $state['values']['folder']);
    }

    public function test_escape_leaves_the_screen_with_the_action_its_screen_binds_it_to(): void
    {
        $back = $this->pressedOn('install-location', ['escape'])['result'];
        $quit = $this->pressedOn('install-guide', ['escape'])['result'];

        $this->assertSame(['leave', MenuAction::goBack()->name()], [$back['action'], $back['on_select']['type']]);
        $this->assertSame(['leave', MenuAction::quit()->name()], [$quit['action'], $quit['on_select']['type']]);
    }

    public function test_a_key_the_screen_does_not_bind_changes_nothing(): void
    {
        $state = $this->pressedOn('install-location', ['ctrl+x', 'f5']);

        $this->assertSame(['folder', self::LOCATION['folder'], null], [
            $state['focus'],
            $state['values']['folder'],
            $state['result'],
        ]);
    }

    /**
     * Where the cursor stands, what the fields hold and what the screen answered once the keys were pressed on the
     * installer's screen of that name, filled with the folder and the address.
     *
     * @param  string  $screen
     * @param  list<string>  $keys
     * @return array{focus: string, values: array<string, string>, result: array<string, mixed>|null}
     */
    private function pressedOn(string $screen, array $keys): array
    {
        $docker = $this->world();

        $docker->run($this->script(), [
            'RELEASE' => dirname(__DIR__, 2),
            'STEP' => 'press',
            'SCREEN' => $screen,
            'KEYS' => implode("\n", $keys),
            'VALUES' => json_encode(self::LOCATION, JSON_THROW_ON_ERROR),
        ]);

        return json_decode((string) file_get_contents("{$docker->home}/result"), true, flags: JSON_THROW_ON_ERROR);
    }

    public function test_the_running_chats_screen_repeats_its_item_for_each_running_conversation(): void
    {
        $docker = $this->world();

        $running = [
            [
                'key' => '/chats/a',
                'driver' => 'claude',
                'started' => '10:15',
            ],
            [
                'key' => '/chats/b',
                'driver' => 'codex',
                'started' => '10:40',
            ],
        ];

        $values = json_encode([
            'project' => 'atlas',
            'running' => $running,
        ], JSON_THROW_ON_ERROR);

        $docker->run($this->script(), [
            'RELEASE' => dirname(__DIR__, 2),
            'STEP' => 'repeat',
            'SCREEN' => 'domain/Terminals/resources/terminal/offline/running-conversations.json',
            'VALUES' => $values,
        ]);

        $items = json_decode((string) file_get_contents("{$docker->home}/result"), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame(['/chats/a', '/chats/b'], array_column($items, 'key'));
        $this->assertSame(['claude', 'codex'], array_column($items, 'label'));
        $this->assertStringContainsString('10:40', $items[1]['detail']);
    }

    public function test_the_server_choice_has_one_item_for_each_linked_journal_that_chooses_it(): void
    {
        $docker = $this->world();

        $values = json_encode([
            'project' => 'atlas',
            'servers' => [['name' => 'first'], ['name' => 'second']],
        ], JSON_THROW_ON_ERROR);

        $docker->run($this->script(), [
            'RELEASE' => dirname(__DIR__, 2),
            'STEP' => 'repeat',
            'SCREEN' => 'domain/Projects/resources/terminal/offline/choose-server.json',
            'VALUES' => $values,
        ]);

        $items = json_decode((string) file_get_contents("{$docker->home}/result"), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame(['first', 'second'], array_column($items, 'key'));
        $this->assertSame(['first', 'second'], array_column($items, 'label'));
    }

    public function test_open_in_browser_on_a_machine_without_a_browser_says_where_to_open_the_address(): void
    {
        $docker = $this->world();

        $docker->run($this->script(), [
            'RELEASE' => dirname(__DIR__, 2),
            'STEP' => 'browserless',
            'PATH' => '/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin',
        ]);

        $values = json_decode((string) file_get_contents("{$docker->home}/result"), true, flags: JSON_THROW_ON_ERROR);

        $this->assertNotSame('', $values['browser_note'] ?? '');
    }

    /**
     * How plain mode answers the installer's screen of that name.
     */
    private function plainInputTypeOf(string $screen): string
    {
        $docker = $this->world();

        $docker->run($this->script(), [
            'RELEASE' => dirname(__DIR__, 2),
            'STEP' => 'input',
            'SCREEN' => $screen,
        ]);

        return trim((string) file_get_contents("{$docker->home}/result"));
    }

    /**
     * The installer's screen of that name as plain lines, filled with the values.
     *
     * @param  string  $screen
     * @param  array<string, string>  $values
     * @return list<string>
     */
    private function plainLinesOf(string $screen, array $values): array
    {
        $docker = $this->world();

        $docker->run($this->script(), [
            'RELEASE' => dirname(__DIR__, 2),
            'STEP' => 'plain',
            'SCREEN' => $screen,
            'VALUES' => json_encode($values, JSON_THROW_ON_ERROR),
        ]);

        return explode("\n", trim((string) file_get_contents("{$docker->home}/result")));
    }

    /**
     * The code the choice of that number ends with on the installer's screen in plain mode: 0 goes on, 1 cancels.
     */
    private function plainAnswerOn(string $screen, string $number): string
    {
        $docker = $this->world();

        $docker->run($this->script(), [
            'RELEASE' => dirname(__DIR__, 2),
            'STEP' => 'answer',
            'SCREEN' => $screen,
            'ANSWER' => $number,
        ]);

        return trim((string) file_get_contents("{$docker->home}/result"));
    }

    /**
     * What pressing Enter on the installer's screen of that name gives back.
     */
    private function enterOn(string $screen): string
    {
        $docker = $this->world();

        $docker->run($this->script(), [
            'RELEASE' => dirname(__DIR__, 2),
            'STEP' => 'enter',
            'SCREEN' => $screen,
        ]);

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
                    [
                        'type' => 'header',
                        'title' => 'Chats',
                        'line' => null,
                    ],
                    [
                        'type' => 'list',
                        'key' => 'list',
                        'items' => $items,
                    ],
                    [
                        'type' => 'keys',
                        'keys' => [
                            [
                                'key' => 'Esc',
                                'label' => 'Back',
                            ],
                        ],
                    ],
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
     * @param  string  $key
     * @param  string  $label
     * @param  string  $detail
     * @return array<string, string|null>
     */
    private static function item(string $key, string $label, string $detail): array
    {
        return [
            'key' => $key,
            'label' => $label,
            'line' => null,
            'detail' => $detail,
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

    /**
     * How the menu library turns the spinners of the screen.
     *
     * @param  array<string, mixed>  $state
     * @return string
     */
    private function spinnerTurns(array $state): string
    {
        $docker = $this->world();

        $docker->run($this->script(), [
            'RELEASE' => dirname(__DIR__, 2),
            'STEP' => 'turns',
            'STATE_JSON' => (string) json_encode($state),
        ]);

        return trim((string) file_get_contents("{$docker->home}/result"));
    }

    /**
     * A screen with a title drawn in 16 colours on the background given.
     */
    private function drawnInColours(string $theme): string
    {
        $docker = $this->world();

        $screen = [
            'screen' => [
                'sections' => [
                    [
                        'type' => 'header',
                        'title' => 'Installing',
                        'line' => null,
                    ],
                ],
            ],
            'focus' => null,
            'values' => [],
        ];

        $docker->run($this->script(), [
            'RELEASE' => dirname(__DIR__, 2),
            'STEP' => 'sized',
            'WIDTH' => '70',
            'HEIGHT' => '14',
            'COLORS' => '16',
            'THEME' => $theme,
            'RAW' => 'yes',
            'SCREEN_JSON' => (string) json_encode($screen),
        ]);

        return (string) file_get_contents("{$docker->home}/result");
    }

    /**
     * The drawn screen without its colour and style codes.
     */
    private static function withoutColours(string $drawn): string
    {
        return (string) preg_replace('/\e\[[0-9;]*m/', '', $drawn);
    }
}
