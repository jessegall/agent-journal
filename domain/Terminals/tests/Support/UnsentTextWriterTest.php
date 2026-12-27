<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Support;

use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\Contracts\RunTextLog;
use App\Engine\Sessions\Data\RunTextPieceData;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\Jobs\WriteStoppedText;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\UnsentTextWriter;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UnsentTextWriter::class)]
final class UnsentTextWriterTest extends EngineTestCase
{
    use StartsTerminalChats;

    private const string NEXT_ORDER = 'Now write about rivers.';

    private RunOrigin $origin;

    private TerminalChat $chat;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        $this->freezeSecond();

        $run = $this->startedClaudeChat();

        $this->chat = TerminalChat::query()->forRun($run->id)->firstOrFail();
        $this->origin = DriverRun::query()->findOrFail($run->id)->origin();

        $this->prompt();
    }

    public function test_the_last_lines_of_a_stopped_text_stand_above_the_message_sent_right_after_the_stop(): void
    {
        $this->show('train', 0, 'The train was red.');
        $this->stopTurn();
        $this->sendNextOrder();

        $this->show('train', 2, ' It never came back.');
        $this->show('train', 1, ' It left at noon.');
        $this->prompt();
        $this->show('rivers', 0, 'A river starts small.');
        $this->travel(5)->seconds();
        $this->writeStoppedText();

        $whole = 'The train was red. It left at noon. It never came back.';

        $this->assertSame([$whole, self::NEXT_ORDER], $this->bodies());
        $this->assertSame(['A river starts small.'], $this->texts()->textsOf($this->origin));
    }

    public function test_only_the_last_of_several_texts_takes_the_lines_that_come_after_the_stop(): void
    {
        $this->show('look', 0, 'I look at the trains.');
        $this->show('train', 0, 'The train was red.');
        $this->stopTurn();
        $this->sendNextOrder();

        $this->show('train', 1, ' It left at noon.');
        $this->prompt();
        $this->writeStoppedText();

        $bodies = $this->bodies();

        $this->assertSame(self::NEXT_ORDER, array_pop($bodies));
        $this->assertSame(['I look at the trains.', 'The train was red. It left at noon.'], $bodies);
    }

    public function test_without_a_stop_the_lines_after_a_message_stay_a_text_of_their_own(): void
    {
        $this->show('train', 0, 'The train was red.');
        $this->sendNextOrder();
        $this->show('train', 1, ' It left at noon.');

        $this->assertSame(['The train was red.', self::NEXT_ORDER], $this->bodies());
        $this->assertSame(['It left at noon.'], $this->texts()->textsOf($this->origin));
    }

    /**
     * Has the terminal pass on the next lines of a text, as its display shows them.
     */
    private function show(string $textId, int $index, string $words): void
    {
        $this->texts()->add($this->origin, RunTextPieceData::new($textId, $index, $words));
    }

    /**
     * Has the driver report the next prompt, which starts a turn.
     */
    private function prompt(): void
    {
        $call = HookCall::ofHookType(HookType::PromptSubmitted);

        $this->dispatch(new RecordHookCallCommand($this->origin->runId, $call, HookResponse::neutral()));
    }

    /**
     * Has the user stop the turn, and lets the moment pass in which they write on.
     */
    private function stopTurn(): void
    {
        $this->dispatch(new StopDriverRunCommand($this->origin->runId));
        $this->travel(400)->milliseconds();
    }

    /**
     * Has the user send the next order in the chat.
     */
    private function sendNextOrder(): void
    {
        $inboxes = $this->domain(InboxesApi::class);

        $this->asActor($this->chat->owner_id, fn () => $inboxes->send($this->chat->inbox_id, self::NEXT_ORDER));
    }

    /**
     * Runs the job that waited since the stop.
     */
    private function writeStoppedText(): void
    {
        foreach (Queue::pushed(WriteStoppedText::class) as $job) {
            $this->app->call([$job, 'handle']);
        }
    }

    /**
     * Where the texts of the run are kept.
     */
    private function texts(): RunTextLog
    {
        return $this->app->make(RunTextLog::class);
    }

    /**
     * What stands in the messages, the oldest first.
     *
     * @return list<string>
     */
    private function bodies(): array
    {
        return DB::table('messages')->orderBy('created_at')->orderBy('id')->pluck('body')->all();
    }
}
