<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Commands;

use Domain\Terminals\Commands\OpenTerminalQuestion\OpenTerminalQuestionCommand;
use Domain\Terminals\Events\TerminalQuestionOpened;
use Domain\Terminals\Tests\Concerns\AsksInTerminals;
use Illuminate\Support\Facades\Event;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(OpenTerminalQuestionCommand::class)]
final class OpenTerminalQuestionTest extends EngineTestCase
{
    use AsksInTerminals;

    public function test_the_chat_keeps_the_newest_question_on_one_line(): void
    {
        Event::fake([TerminalQuestionOpened::class]);

        $chat = $this->askingChat();

        $this->dispatch(new OpenTerminalQuestionCommand($chat->id, "Which\n  size?"));

        $this->assertSame('Which size?', $chat->fresh()->open_question->get());
        Event::assertDispatchedTimes(TerminalQuestionOpened::class, 2);
    }
}
