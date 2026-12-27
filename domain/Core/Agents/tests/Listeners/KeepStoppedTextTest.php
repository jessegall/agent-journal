<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Listeners;

use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\Contracts\RunTextLog;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Events\DriverRunStopRequested;
use Carbon\CarbonImmutable;
use Domain\Core\Agents\Jobs\WriteStoppedText;
use Domain\Core\Agents\Listeners\KeepStoppedText;
use Domain\Core\Agents\Support\ShownTextKeeper;
use Domain\Core\Agents\Tests\Support\ShowsTurnTexts;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Sleep;
use Override;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

/**
 * What becomes of the text an agent in a terminal still shows after its turn was stopped.
 */
#[ListenerTest(KeepStoppedText::class)]
final class KeepStoppedTextTest extends EngineTestCase
{
    use ShowsTurnTexts;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        $this->freezeSecond();

        $this->startTurn();
    }

    public function test_what_still_comes_in_after_the_stop_stands_in_the_one_text_above_it(): void
    {
        $stoppedAt = now();

        $this->show('story', 0, 'Once upon a time.');
        $this->dispatch(new StopDriverRunCommand($this->runId));
        $this->assertSame([], $this->bodies());

        $this->show('story', 1, ' There was a lamp.');
        $this->travel(5)->seconds();
        $this->writeStoppedText();

        $message = DB::table('messages')->sole();

        $this->assertSame('Once upon a time. There was a lamp.', $message->body);
        $this->assertTrue($stoppedAt->isAfter($message->created_at));

        $this->prompt();
        $this->assertCount(1, $this->bodies());
    }

    public function test_lines_that_come_in_after_the_next_prompt_grow_the_stopped_text_above_it(): void
    {
        $this->showTrainAndStop();
        $this->prompt();

        $this->show('train', 2, ' It never came back.');
        $this->show('train', 1, ' It left at noon.');
        $this->show('rivers', 0, 'A river starts small.');

        $this->assertSame(['The train was red.'], $this->bodies());
        $this->assertSame(['A river starts small.'], $this->openTexts());

        $this->writeStoppedText();

        $this->assertSame(['The train was red. It left at noon. It never came back.'], $this->bodies());
        $this->assertSame(['A river starts small.'], $this->openTexts());

        // Its writer went on writing, so nobody changed the text.
        $this->assertSame([1], DB::table('messages')->pluck('version')->all());
    }

    public function test_a_next_turn_that_uses_a_tool_writes_only_its_own_words(): void
    {
        $this->showTrainAndStop();
        $this->prompt();

        $this->show('train', 1, ' It left at noon.');
        $this->show('rivers', 0, 'A river starts small.');
        $this->useTool();

        $this->assertSame(['The train was red.', 'A river starts small.'], $this->bodies());

        $this->writeStoppedText();

        $this->assertSame(['The train was red. It left at noon.', 'A river starts small.'], $this->bodies());
    }

    public function test_the_end_of_a_short_next_turn_loses_no_line_of_the_stopped_one(): void
    {
        $this->showTrainAndStop();
        $this->prompt();

        $this->show('train', 1, ' It left at noon.');
        $this->texts()->clear($this->origin());
        $this->show('train', 2, ' It never came back.');
        $this->writeStoppedText();

        $this->assertSame(['The train was red. It left at noon. It never came back.'], $this->bodies());
        $this->assertSame([], $this->openTexts());
    }

    public function test_a_line_that_comes_in_after_the_text_was_settled_is_only_that_line(): void
    {
        $this->showTrainAndStop();
        $this->prompt();

        $this->show('train', 1, ' It left at noon.');
        $this->writeStoppedText();
        $this->show('train', 2, ' It never came back.');

        $this->assertSame(['The train was red. It left at noon.'], $this->bodies());
        $this->assertSame(['It never came back.'], $this->openTexts());
    }

    public function test_a_second_stop_within_the_wait_keeps_both_texts_whole(): void
    {
        $this->showTrainAndStop();
        $this->prompt();

        $this->show('train', 1, ' It left at noon.');
        $this->show('rivers', 0, 'A river starts small.');
        $this->travel(1)->seconds();
        $this->dispatch(new StopDriverRunCommand($this->runId));

        $this->assertSame(['The train was red. It left at noon.'], $this->bodies());

        $this->prompt();
        $this->show('rivers', 1, ' It ends in the sea.');
        $this->writeStoppedText();

        $this->assertSame(
            ['The train was red. It left at noon.', 'A river starts small. It ends in the sea.'],
            $this->bodies(),
        );
    }

    public function test_lines_wait_for_another_try_while_another_process_holds_the_texts(): void
    {
        $this->showTrainAndStop();
        $this->prompt();
        $this->show('train', 1, ' It left at noon.');

        $lock = Cache::lock("run-text-pieces:{$this->runId}:lock", 60);

        // Waiting for the lock moves the clock, which stands still here.
        Sleep::fake(syncWithCarbon: true);

        $lock->get();
        $this->writeStoppedText();
        $lock->release();

        $this->assertSame(['The train was red.'], $this->bodies());

        Queue::assertPushedTimes(WriteStoppedText::class, 2);

        $this->app->call([Queue::pushed(WriteStoppedText::class)->last(), 'handle']);

        $this->assertSame(['The train was red. It left at noon.'], $this->bodies());
    }

    public function test_a_run_outside_a_chat_awaits_no_lines_after_the_first_try(): void
    {
        $origin = new RunOrigin($this->runId, $this->origin()->actorId, 'no-chat');
        $keeper = $this->app->make(ShownTextKeeper::class);
        $stoppedAt = CarbonImmutable::now();

        $this->show('train', 0, 'The train was red.');

        $keeper->hold($origin, $stoppedAt);

        $this->assertTrue($keeper->keepLastLines($origin, $stoppedAt));
    }

    public function test_a_stop_before_any_word_writes_nothing_and_leaves_the_next_turn_alone(): void
    {
        $this->dispatch(new StopDriverRunCommand($this->runId));
        $this->prompt();
        $this->show('rivers', 0, 'A river starts small.');
        $this->writeStoppedText();

        $this->assertSame([], $this->bodies());
        $this->assertSame(['A river starts small.'], $this->openTexts());
    }

    public function test_a_next_turn_that_gives_its_text_the_same_id_keeps_its_words(): void
    {
        $this->showTrainAndStop();
        $this->prompt();
        $this->texts()->clear($this->origin());

        $this->show('train', 0, 'A river starts small.');
        $this->writeStoppedText();

        $this->assertSame(['The train was red.'], $this->bodies());
        $this->assertSame(['A river starts small.'], $this->openTexts());
    }

    public function test_a_stopped_text_the_driver_reports_whole_later_is_not_written_again(): void
    {
        $this->showTrainAndStop();
        $this->prompt();

        $this->show('train', 1, ' It left at noon.');
        $this->texts()->clear($this->origin());
        $this->writeStoppedText();

        $whole = ['reported' => 'The train was red. It left at noon.'];

        $this->texts()->noteTool($this->origin(), $whole, isWork: true);

        $this->assertSame([], $this->openTexts());
        $this->assertCount(1, $this->bodies());
    }

    public function test_each_stopped_turn_of_a_terminal_is_told_apart_and_a_second_stop_of_one_is_not(): void
    {
        $turnIds = [];

        Event::listen(static function (DriverRunStopRequested $stop) use (&$turnIds): void {
            $turnIds[] = $stop->turnId->get();
        });

        $this->dispatch(new StopDriverRunCommand($this->runId));
        $this->dispatch(new StopDriverRunCommand($this->runId));
        $this->prompt();
        $this->dispatch(new StopDriverRunCommand($this->runId));

        $this->assertSame($turnIds[0], $turnIds[1]);
        $this->assertNotSame($turnIds[0], $turnIds[2]);
    }

    /**
     * Has the terminal show the start of a text, and its turn stopped.
     */
    private function showTrainAndStop(): void
    {
        $this->show('train', 0, 'The train was red.');
        $this->dispatch(new StopDriverRunCommand($this->runId));
        $this->travel(400)->milliseconds();
    }

    /**
     * Has the agent request a tool, before which what it wrote is written.
     */
    private function useTool(): void
    {
        $this->app->make(ShownTextKeeper::class)->keep($this->origin());
    }

    /**
     * What the run wrote and stands in no message yet.
     *
     * @return list<string>
     */
    private function openTexts(): array
    {
        return $this->texts()->textsOf($this->origin());
    }

    /**
     * Where the texts of the run are kept.
     */
    private function texts(): RunTextLog
    {
        return $this->app->make(RunTextLog::class);
    }
}
