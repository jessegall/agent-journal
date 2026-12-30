<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Commands;

use Domain\Terminals\Commands\AskAboutTerminalUpdates\AskAboutTerminalUpdatesCommand;
use Domain\Terminals\Data\TerminalUpdateData;
use Domain\Terminals\Enums\UpdateQuestion;
use Domain\Terminals\Events\TerminalUpdateChanged;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\TerminalUpdateLog;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AskAboutTerminalUpdatesCommand::class)]
final class AskAboutTerminalUpdatesTest extends EngineTestCase
{
    use StartsTerminalChats;

    public function test_the_question_waits_for_a_terminal_that_gives_signs(): void
    {
        $chat = $this->chat();
        $log = $this->app->make(TerminalUpdateLog::class);

        $this->dispatch(new AskAboutTerminalUpdatesCommand($chat->id));

        $this->assertTrue($log->stateOf($chat->driver_run_id)->isEmpty());

        $log->note($chat->driver_run_id, new TerminalUpdateData(needsUpdate: true, needsRestart: false, canAsk: true));

        $this->recordEvents();

        $this->dispatch(new AskAboutTerminalUpdatesCommand($chat->id));

        $this->assertSame(UpdateQuestion::Asked, $log->stateOf($chat->driver_run_id)->get()->question);
        $this->assertRaised(TerminalUpdateChanged::class);

        $log->note($chat->driver_run_id, $log->stateOf($chat->driver_run_id)->get()->withQuestion(UpdateQuestion::Shown));
        $this->dispatch(new AskAboutTerminalUpdatesCommand($chat->id));

        $this->assertSame(UpdateQuestion::Shown, $log->stateOf($chat->driver_run_id)->get()->question);
    }

    /**
     * A chat whose terminal runs now.
     */
    private function chat(): TerminalChat
    {
        return TerminalChat::query()->forRun($this->startedChat()->id)->sole();
    }
}
