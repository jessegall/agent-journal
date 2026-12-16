<?php

declare(strict_types=1);

namespace Tests\Install;

use App\Engine\Testing\EngineTestCase;
use App\Engine\Testing\RecordedDocker;
use Override;

/**
 * The journal command's start screen between the person and the journal: a read overtaken by a choice is dropped, Start
 * posts the screen the person saw, leaving ends quietly, and a refused or unreachable start shows a screen again.
 */
final class StartScreenScriptTest extends EngineTestCase
{
    /**
     * The name the fixture's settings give the journal.
     */
    private const string APP_NAME = 'Team Journal';

    /**
     * The status a start screen that is left with Esc ends with.
     */
    private const int LEFT = 130;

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

    public function test_a_read_that_a_choice_overtook_is_dropped(): void
    {
        $home = $this->runFixture('stale_refresh');

        $this->assertSame('new', $this->written($home, 'model'));
    }

    public function test_leaving_the_start_screen_ends_quietly(): void
    {
        $home = $this->runFixture('esc');

        $this->assertSame((string) self::LEFT, $this->written($home, 'status'));
        $this->assertSame('', $this->written($home, 'stdout'));
        $this->assertSame('', $this->written($home, 'stderr'));
    }

    public function test_a_refused_start_shows_the_screen_again_and_starts_with_the_next_choice(): void
    {
        $home = $this->runFixture('refused');

        $this->assertSame('0', $this->written($home, 'status'));
        $this->assertSame('2', $this->written($home, 'posts'));
        $this->assertSame(['first', 'second'], explode("\n", $this->written($home, 'shown-revisions')));
        $this->assertSame(['saw-1', 'saw-2'], explode("\n", $this->written($home, 'posted-revisions')));
        $this->assertSame('new', json_decode($this->written($home, 'stdout'), true)['model']);
    }

    public function test_a_start_the_journal_cannot_be_reached_for_shows_the_offline_screen_and_starts_nothing(): void
    {
        $home = $this->runFixture('unreachable');

        $this->assertSame('journal-offline', $this->written($home, 'second-screen'));
        $this->assertStringStartsWith(self::APP_NAME, $this->written($home, 'second-title'));
        $this->assertSame('1', $this->written($home, 'posts'));
        $this->assertSame('', $this->written($home, 'stdout'));
        $this->assertSame((string) self::LEFT, $this->written($home, 'status'));
    }

    /**
     * Runs the fixture's step and gives the home folder it wrote its files in.
     */
    private function runFixture(string $step): string
    {
        $this->docker = RecordedDocker::missing();

        $run = $this->docker->run(dirname(__DIR__).'/Fixtures/TerminalMenu/start-screen-flow.sh', [
            'RELEASE' => dirname(__DIR__, 2),
            'STEP' => $step,
        ]);

        $this->assertSame(0, $run->exitCode, $run->errorOutput);

        return $this->docker->home;
    }

    /**
     * What the fixture wrote in the file, without its last line break.
     */
    private function written(string $home, string $name): string
    {
        return trim((string) file_get_contents("{$home}/{$name}"));
    }
}
