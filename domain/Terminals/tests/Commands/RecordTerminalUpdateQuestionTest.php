<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Commands;

use Domain\Terminals\Commands\RecordTerminalUpdateQuestion\RecordTerminalUpdateQuestionCommand;
use Domain\Terminals\Data\TerminalUpdateData;
use Domain\Terminals\Enums\UpdateQuestion;
use Domain\Terminals\Events\TerminalUpdateChanged;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\TerminalUpdateLog;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RecordTerminalUpdateQuestionCommand::class)]
final class RecordTerminalUpdateQuestionTest extends EngineTestCase
{
    use StartsTerminalChats;

    public function test_the_chat_hears_where_the_question_stands_in_the_terminal(): void
    {
        $chat = TerminalChat::query()->forRun($this->startedChat()->id)->sole();
        $log = $this->app->make(TerminalUpdateLog::class);
        $log->note($chat->driver_run_id, new TerminalUpdateData(needsUpdate: true, needsRestart: false, canAsk: true));
        $this->recordEvents();

        $this->dispatch(new RecordTerminalUpdateQuestionCommand($chat->id, UpdateQuestion::Shown));

        $this->assertSame(UpdateQuestion::Shown, $log->stateOf($chat->driver_run_id)->get()->question);
        $this->assertRaised(TerminalUpdateChanged::class);
    }
}
