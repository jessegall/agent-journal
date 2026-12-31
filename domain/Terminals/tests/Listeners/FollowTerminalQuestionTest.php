<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Listeners;

use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\HookResponse;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use Domain\Terminals\Listeners\FollowTerminalQuestion;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Tests\Concerns\AsksInTerminals;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(FollowTerminalQuestion::class)]
final class FollowTerminalQuestionTest extends EngineTestCase
{
    use AsksInTerminals;

    public function test_what_claude_asks_in_its_terminal_stays_open_until_it_is_answered(): void
    {
        $run = $this->startedClaudeChat();
        $chat = TerminalChat::query()->forRun($run->id)->sole();

        $this->callQuestionHook($run->id, 'PreToolUse');

        $this->assertSame('Which colour?', $chat->fresh()->open_question->get());

        $this->callHook($run->id, [
            'hook_event_name' => 'PostToolUse',
            'tool_name' => 'Read',
            'tool_use_id' => 'read-1',
            'tool_input' => ['file_path' => '/projects/journal/README.md'],
        ]);

        $this->assertTrue($chat->fresh()->open_question->isDefined());

        $this->callQuestionHook($run->id, 'PostToolUse');

        $this->assertTrue($chat->fresh()->open_question->isEmpty());
    }

    #[TestWith(['Stop'])]
    #[TestWith(['SessionEnd'])]
    #[TestWith(['SessionStart'])]
    #[TestWith(['UserPromptSubmit'])]
    public function test_a_question_ends_when_a_turn_starts_or_ends(string $event): void
    {
        $chat = $this->askingChat();

        $this->callHook($chat->driver_run_id, [
            'hook_event_name' => $event,
            'prompt' => 'Go on',
        ]);

        $this->assertTrue($chat->fresh()->open_question->isEmpty());
    }

    public function test_a_question_the_journal_refused_never_opens(): void
    {
        $run = $this->startedClaudeChat();

        $this->callQuestionHook($run->id, 'PreToolUse', new HookResponse(HookDecision::Deny));

        $this->assertFalse(TerminalChat::query()->forRun($run->id)->askingUser()->exists());
    }

    public function test_a_question_goes_with_its_terminal(): void
    {
        $chat = $this->askingChat();

        $this->dispatch(new EndDriverRunCommand($chat->driver_run_id));

        $this->assertTrue($chat->fresh()->open_question->isEmpty());
    }
}
