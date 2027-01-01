<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Engine\Sessions\Enums\CompactionEnd;
use App\Engine\Sessions\Events\RunCompactionEnded;
use App\Engine\Sessions\Events\RunCompactionStarted;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Chat\Listeners\MarkRunCompaction;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Contracts\Events\Dispatcher;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MarkRunCompaction::class)]
final class MarkRunCompactionTest extends EngineTestCase
{
    use SeedsInbox;

    private string $chatId;

    private DriverRun $run;

    public function test_a_compaction_with_nothing_said_meanwhile_stays_one_line_that_is_done(): void
    {
        $this->start();
        $started = $this->lines();

        $this->end(CompactionEnd::Finished);
        $this->end(CompactionEnd::Finished);

        $this->assertSame([[$started[0][0], 'compact', 'Compacted', 'tick']], $this->lines());
        $this->assertSame([[$started[0][0], 'compacting', 'Compacting…', 'minimize']], $started);
    }

    public function test_a_message_in_between_leaves_the_first_line_and_draws_the_end_below_it(): void
    {
        $this->start();
        $this->travel(1)->seconds();
        $this->fillInbox($this->chatId, $this->current()->actor(), 1);
        $this->travel(1)->seconds();

        $this->end(CompactionEnd::Finished);

        $this->assertSame(['compaction_left', 'compact'], array_column($this->lines(), 1));
    }

    public function test_a_stopped_compaction_keeps_its_line_without_the_ring(): void
    {
        $this->start();

        $this->end(CompactionEnd::Stopped);

        $this->assertSame([[$this->lines()[0][0], 'compaction_left', 'Compaction stopped', 'minimize']], $this->lines());
    }

    /**
     * Has a compaction start in a run of the signed-in actor in a new chat.
     */
    private function start(): void
    {
        $this->chatId = $this->openInbox('Talk', [$this->actor()])->id;
        $this->run = $this->workInRun($this->current()->actor(), $this->chatId);

        $origin = $this->run->origin();

        $this->app->make(Dispatcher::class)
            ->dispatch(new RunCompactionStarted($origin->runId, $origin->actorId, $origin->subject));
    }

    private function end(CompactionEnd $end): void
    {
        $origin = $this->run->origin();

        $this->app->make(Dispatcher::class)
            ->dispatch(new RunCompactionEnded($origin->runId, $origin->actorId, $origin->subject, $end));
    }

    /**
     * The lines of the chat, the oldest first: their id, key, words and icon.
     *
     * @return list<array{string, string, string, string}>
     */
    private function lines(): array
    {
        return ChatMark::query()->inInbox($this->chatId)->orderBy('id')->get()
            ->map(static fn (ChatMark $mark): array => [
                $mark->id,
                $mark->mark_key->get(),
                $mark->subject->get(),
                $mark->shownIcon()->value,
            ])
            ->all();
    }
}
