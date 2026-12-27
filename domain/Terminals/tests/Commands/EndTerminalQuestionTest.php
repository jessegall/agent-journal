<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Commands;

use Domain\Terminals\Commands\EndTerminalQuestion\EndTerminalQuestionCommand;
use Domain\Terminals\Events\TerminalQuestionEnded;
use Domain\Terminals\Tests\Concerns\AsksInTerminals;
use Illuminate\Support\Facades\Event;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(EndTerminalQuestionCommand::class)]
final class EndTerminalQuestionTest extends EngineTestCase
{
    use AsksInTerminals;

    public function test_an_open_question_ends_once(): void
    {
        Event::fake([TerminalQuestionEnded::class]);

        $chat = $this->askingChat();

        $this->dispatch(new EndTerminalQuestionCommand($chat->id));
        $this->dispatch(new EndTerminalQuestionCommand($chat->id));

        $this->assertTrue($chat->fresh()->open_question->isEmpty());
        Event::assertDispatchedTimes(TerminalQuestionEnded::class, 1);
    }
}
