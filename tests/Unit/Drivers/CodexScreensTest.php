<?php

declare(strict_types=1);

namespace Tests\Unit\Drivers;

use App\Agents\Drivers\DefaultDrivers;
use App\Agents\Drivers\Enums\PauseReason;
use App\Files\Contracts\Files;
use App\Hosts\Protocol\Payloads\HostFramePayload;
use App\Terminals\Screens\Enums\ScreenType;
use App\Terminals\Screens\ScreenClassifier;
use App\Terminals\Screens\ScreenHolds;
use App\Terminals\Screens\ScreenReading;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\Recordings\TerminalCapture;
use Tests\TestCase;

/**
 * The journal reads Codex's screen as the pinned build was recorded drawing it: its first start ready at the composer,
 * the background server's question and the pickers of its key scripts as their families, and a reworded menu still as its family, holding for its user.
 */
#[Group('end-to-end')]
final class CodexScreensTest extends TestCase
{
    private const int COLUMNS = 120;

    private const int ROWS = 24;

    public function test_a_first_start_reads_as_ready_at_its_composer(): void
    {
        $frames = $this->framesOf('first-start');

        $this->journal->assertResult(ScreenType::PromptReady, $this->readingOf($frames[array_key_last($frames)])->type);
    }

    public function test_the_pickers_a_key_script_passes_read_as_their_families(): void
    {
        $families = [];

        foreach ([
            ...$this->framesOf('model-choice'),
            ...$this->framesOf('effort-change'),
        ] as $frame) {
            $families[] = $this->readingOf($frame)->menu?->name;
        }

        $seen = array_values(array_unique(array_filter($families)));
        sort($seen);

        $this->journal->assertResult(['background-server', 'model-picker', 'reasoning-picker'], $seen);
    }

    public function test_a_reworded_menu_still_reads_as_its_family_and_holds_for_it(): void
    {
        $frame = $this->frame([
            'Do you TRUST THIS FOLDER? Its folder settings load.',
            '',
            '› 1. Yes, trust and continue',
            '  2. No, quit',
        ], 400);

        $reading = $this->readingOf($frame);

        $this->journal->assertResult(
            [ScreenType::Menu, 'folder-trust', true, PauseReason::TrustRequired],
            [$reading->type, $reading->menu?->name, $reading->isStill, new ScreenHolds()->holdOf($reading)->reason],
        );
    }

    public function test_an_empty_composer_reads_as_ready_and_a_draft_does_not(): void
    {
        $empty = $this->frame([
            '',
            '› Ask Codex to do anything',
            '',
            '  ? for shortcuts',
        ], 300, cursorRow: 1, cursorColumn: 2);
        $draft = $this->frame(['', '› hello', '', '  ? for shortcuts'], 300, cursorRow: 1, cursorColumn: 7);

        $this->journal->assertResult(
            [ScreenType::PromptReady, ScreenType::Unknown],
            [$this->readingOf($empty)->type, $this->readingOf($draft)->type],
        );
    }

    public function test_an_empty_composer_over_a_footer_whose_long_folder_wraps_reads_as_ready(): void
    {
        // As Codex 0.172.0 draws it in a long working folder: the status line wraps onto a second indented row.
        $wrapped = $this->frame([
            '',
            '› Ask Codex to do anything',
            '',
            '  GPT-6-Luna low · /private/var/folders/xx/project-folder-of-a-long-name/project/.journal/',
            '  sessions/01aaaaaaaaaaaaaaaaaaaaaaaa/start · Check pending journal work',
            '  ← for agents · ? for shortcuts                                         ⚠ 2 warnings · f2 to view',
        ], 300, cursorRow: 1, cursorColumn: 2);

        $this->journal->assertResult(ScreenType::PromptReady, $this->readingOf($wrapped)->type);
    }

    public function test_an_empty_composer_under_codexs_working_line_does_not_read_as_ready(): void
    {
        // As Codex 0.172.0 draws a turn at work: its composer stays open under the line that offers to interrupt.
        $working = $this->frame([
            '› Check your pending journal work.',
            '',
            '• Starting MCP servers (1/3): codex_apps, journal (0s • esc to interrupt)',
            '',
            '› Ask Codex to do anything',
            '',
            '  ← for agents · ? for shortcuts',
        ], 300, cursorRow: 4, cursorColumn: 2);

        $hook = $this->frame([
            '› Check your pending journal work.',
            '',
            '· Running hook · Check your pending journal work.',
            '',
            '› Ask Codex to do anything',
            '',
            '  ← for agents · ? for shortcuts',
        ], 300, cursorRow: 4, cursorColumn: 2);

        $this->journal->assertResult(
            [ScreenType::Unknown, ScreenType::Unknown],
            [$this->readingOf($working)->type, $this->readingOf($hook)->type],
        );
    }

    public function test_a_pause_in_a_streamed_answer_does_not_hold_the_composer_still(): void
    {
        // As the recording caught it: mid-answer Codex draws no working line, and its stream pauses about 500 ms.
        $rows = [
            '› Check your pending journal work.',
            '',
            '• I’ll',
            '',
            '› Ask Codex to do anything',
            '',
            '  ← for agents · ? for shortcuts',
        ];
        $pause = $this->readingOf($this->frame($rows, 500, cursorRow: 4, cursorColumn: 2));
        $done = $this->readingOf($this->frame($rows, 1_600, cursorRow: 4, cursorColumn: 2));

        $this->journal->assertResult([false, true], [$pause->isStill, $done->isStill]);
    }

    private function readingOf(HostFramePayload $frame): ScreenReading
    {
        $layout = $this->journal->driverProfile(DefaultDrivers::CODEX)->layout();

        return new ScreenClassifier()->readingOf($layout, $frame);
    }

    /**
     * @return list<HostFramePayload>
     */
    private function framesOf(string $recording): array
    {
        $path = TerminalCapture::folderOf(DefaultDrivers::CODEX, $recording)->child('frames.json');
        $frames = $this->journal->service(Files::class)->readJson($path);

        return array_map(fn (array $frame) => HostFramePayload::from($frame['frame']), $frames);
    }

    /**
     * @param  list<string>  $drawn
     */
    private function frame(array $drawn, int $unchangedMs, int $cursorRow = 0, int $cursorColumn = 0): HostFramePayload
    {
        $rows = array_pad($drawn, self::ROWS, '');

        return HostFramePayload::from([
            'rows' => $rows,
            'cursor_row' => $cursorRow,
            'cursor_column' => $cursorColumn,
            'columns' => self::COLUMNS,
            'buffer' => 'normal',
            'captured' => 1_000,
            'unchanged_ms' => array_fill(0, self::ROWS, $unchangedMs),
            'buffer' => 'alternate',
        ]);
    }
}
