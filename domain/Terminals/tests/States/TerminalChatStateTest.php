<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\States;

use App\Engine\Actors\ActorResolver;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\Testing\Attributes\StateTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Models\Message;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\States\TerminalChatState;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use PhpOption\None;

#[StateTest(TerminalChatState::class)]
final class TerminalChatStateTest extends EngineTestCase
{
    use StartsTerminalChats;

    private const string SAMPLE_TYPED = 'Please rename the folder.';

    private const string SAMPLE_CLOSING_WORDS = 'The folder is renamed.';

    public function test_a_typed_prompt_becomes_the_users_message_and_the_agent_has_read_it(): void
    {
        $chat = $this->chat();

        $this->hook($chat, 'UserPromptSubmit', ['prompt' => self::SAMPLE_TYPED]);

        $messages = $this->messagesOf($chat);

        $this->assertCount(1, $messages);
        $this->assertSame(self::SAMPLE_TYPED, $messages[0]->body);
        $this->assertSame($chat->owner_id, $messages[0]->actor_id);
        $this->assertTrue($messages[0]->isReadBy($this->domain(ActorResolver::class)->actorOf($chat->agent_actor_id)));
    }

    public function test_the_line_the_journal_typed_to_wake_the_program_is_not_written(): void
    {
        $chat = $this->chat();

        $this->hook($chat, 'UserPromptSubmit', ['prompt' => __('agents.states.root.wake')]);

        $this->assertCount(0, $this->messagesOf($chat));
    }

    public function test_notices_and_the_programs_hook_feedback_are_not_written(): void
    {
        $chat = $this->chat();

        $this->hook($chat, 'UserPromptSubmit', ['prompt' => '[journal] A message is waiting.']);
        $this->hook($chat, 'UserPromptSubmit', ['prompt' => '<task-notification>done</task-notification>']);
        $this->hook($chat, 'UserPromptSubmit', ['prompt' => 'Go on <system-reminder>Remember.</system-reminder>']);
        $this->hook($chat, 'UserPromptSubmit', ['prompt' => '  ']);

        $this->assertCount(0, $this->messagesOf($chat));
    }

    public function test_the_closing_words_of_a_turn_become_the_agents_message_once(): void
    {
        $chat = $this->chat();

        $this->hook($chat, 'Stop', ['last_assistant_message' => self::SAMPLE_CLOSING_WORDS]);
        $this->hook($chat, 'Stop', ['last_assistant_message' => self::SAMPLE_CLOSING_WORDS]);

        $messages = $this->messagesOf($chat);

        $this->assertCount(1, $messages);
        $this->assertSame(self::SAMPLE_CLOSING_WORDS, $messages[0]->body);
        $this->assertSame($chat->agent_actor_id, $messages[0]->actor_id);
    }

    public function test_a_stop_without_closing_words_writes_nothing(): void
    {
        $chat = $this->chat();

        $this->hook($chat, 'Stop', []);

        $this->assertCount(0, $this->messagesOf($chat));
    }

    /**
     * @return TerminalChat
     */
    private function chat(): TerminalChat
    {
        $run = $this->startedChat();

        return TerminalChat::query()->ofRun($run->id)->firstOrFail();
    }

    /**
     * @return list<Message>
     */
    private function messagesOf(TerminalChat $chat): array
    {
        return $this->domain(InboxesApi::class)->messagesAfter($chat->inbox_id, None::create(), 20)->all();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function hook(TerminalChat $chat, string $event, array $payload): void
    {
        $call = new HookCall($event, '', None::create(), $payload, ToolType::Other, None::create());

        $this->dispatch(new ListenHookCommand($chat->agent_actor_id, $call));
    }
}
