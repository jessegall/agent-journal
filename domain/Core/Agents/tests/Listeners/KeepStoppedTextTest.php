<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Listeners;

use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\Events\DriverRunStopRequested;
use Domain\Core\Agents\Listeners\KeepStoppedText;
use Domain\Core\Agents\Tests\Support\ShowsTurnTexts;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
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
}
