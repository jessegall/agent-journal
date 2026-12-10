<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Sessions;

use App\Agents\Commands\StartTurn\StartTurnCommand;
use App\Deprecated\Sessions\Commands\BeginDriverTurn\BeginDriverTurnCommand;
use App\Deprecated\Sessions\Commands\MarkSessionDriverReady\MarkSessionDriverReadyCommand;
use App\Deprecated\Sessions\Commands\RecordTurnThinking\RecordTurnThinkingCommand;
use App\Deprecated\Sessions\Commands\StartSessionDriver\StartSessionDriverCommand;
use App\Deprecated\Sessions\Data\TurnRequest;
use App\Deprecated\Sessions\Events\TurnThinkingChanged;
use App\Deprecated\Sessions\Models\SessionTurn;
use Closure;
use Illuminate\Support\Facades\Queue;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\TestCase;

/**
 * A batch of thinking joins the turn the generation runs, once per sequence and up to the display limit on a whole
 * character; another generation's batch changes nothing, and each change names the inbox the turn answers in.
 */
#[TestsCommand(RecordTurnThinkingCommand::class)]
final class RecordTurnThinkingTest extends TestCase
{
    use CommitsHookRecords;

    protected const array TABLES = ['session_turns'];

    private const string GENERATION = '00000000-0000-4000-8000-000000000004';

    private const string FIRST_BATCH = 'First ';

    private const string SECOND_BATCH = 'then second.';

    public function test_each_sequence_joins_once_and_another_generation_changes_nothing(): void
    {
        $turn = $this->runningTurn();
        $this->journal->observeEvents(TurnThinkingChanged::class);

        $this->record($turn, 1, self::FIRST_BATCH);
        $this->record($turn, 1, self::FIRST_BATCH);
        $this->record($turn, 2, self::SECOND_BATCH);
        $other = new RecordTurnThinkingCommand($turn->session_id, $turn->id, 'another-generation', 3, 'Not mine.');
        $this->journal->asSystem($other);

        $turn->refresh();
        $recorded = [$turn->thinking_text, $turn->thinking_sequence, $turn->thinking_revision];
        $this->assertSame([self::FIRST_BATCH.self::SECOND_BATCH, 2, 2], $recorded);
        $this->journal->assertEvent(TurnThinkingChanged::class, $this->repliesIn($turn->reply_inbox_id), 2);
    }

    public function test_past_the_display_limit_only_whole_characters_stay_and_later_batches_only_move_on(): void
    {
        $turn = $this->runningTurn();
        $nearlyFull = str_repeat('a', SessionTurn::THINKING_BYTE_LIMIT - 1);

        $this->record($turn, 1, $nearlyFull);
        $this->record($turn, 2, 'é and more');
        $this->record($turn, 3, 'still more');

        $turn->refresh();
        $this->assertSame($nearlyFull, $turn->thinking_text);
        $kept = [$turn->is_thinking_truncated, $turn->thinking_sequence, $turn->thinking_revision];
        $this->assertSame([true, 3, 2], $kept);
    }

    private function runningTurn(): SessionTurn
    {
        Queue::fake();
        $session = $this->journal->owner()->agent('Writer')->sharedInbox('Owner', 'Writer')->sessionOf('Writer');
        $inbox = $this->journal->sharedInboxOf('Owner', 'Writer');
        $request = TurnRequest::forSession($session, 'Think it over.', [], $inbox->id);
        $this->journal->asSystem(new StartTurnCommand($request));
        $this->journal->asSystem(new StartSessionDriverCommand($session->id, self::GENERATION));
        $this->journal->asSystem(new MarkSessionDriverReadyCommand($session->id, 'resume', self::GENERATION));
        $this->journal->asSystem(new BeginDriverTurnCommand($session->id, $request->id, self::GENERATION));

        return $session->turns()->findOrFail($request->id);
    }

    /**
     * @return Closure(TurnThinkingChanged): bool
     */
    private function repliesIn(string|null $inboxId = null): Closure
    {
        return fn (TurnThinkingChanged $event) => $inboxId !== null && $event->replyInboxId === $inboxId;
    }

    private function record(SessionTurn $turn, int $sequence, string $text): void
    {
        $batch = new RecordTurnThinkingCommand($turn->session_id, $turn->id, self::GENERATION, $sequence, $text);
        $this->journal->asSystem($batch);
    }
}
