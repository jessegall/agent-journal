<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\States;

use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use Domain\Chat\States\ChatRootState;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Tests\Support\Attributes\StateTest;
use Tests\Support\EngineTestCase;

#[StateTest(ChatRootState::class)]
final class ChatRootStateTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_only_the_agent_itself_starts_a_chat_not_a_subagent_of_its_program(): void
    {
        $this->actor();

        $agentId = $this->agentActor()->actorId();
        $own = $this->dispatch(new ListenHookCommand($agentId, self::startOfChat([])));
        $subagent = $this->dispatch(new ListenHookCommand($agentId, self::startOfChat(['agent_id' => 'child'])));

        $this->assertNotSame(__('chat.prompts.subagent_starts_no_chat'), $own->reason->getOrElse(''));
        $this->assertSame(HookDecision::Deny, $subagent->decision);
        $this->assertSame(__('chat.prompts.subagent_starts_no_chat'), $subagent->reason->getOrElse(''));
    }

    public function test_a_subagent_without_a_run_of_its_own_writes_no_message_under_the_name_of_the_agent(): void
    {
        $this->actor();

        $agentId = $this->agentActor()->actorId();
        $own = $this->dispatch(new ListenHookCommand($agentId, self::requestFor('messages_create', [])));

        $subagent = $this->dispatch(
            new ListenHookCommand($agentId, self::requestFor('messages_create', ['agent_id' => 'child'])),
        );

        $this->assertNotSame(__('chat.prompts.subagent_writes_no_message'), $own->reason->getOrElse(''));
        $this->assertSame(__('chat.prompts.subagent_writes_no_message'), $subagent->reason->getOrElse(''));
    }

    public function test_a_subagent_with_a_run_of_its_own_writes_messages_under_its_own_name(): void
    {
        $this->actor();

        $request = self::requestFor('messages_create', ['agent_id' => 'child'])->fromRun('run-of-the-child', true);
        $answer = $this->dispatch(new ListenHookCommand($this->agentActor()->actorId(), $request));

        $this->assertNotSame(__('chat.prompts.subagent_writes_no_message'), $answer->reason->getOrElse(''));
    }

    /**
     * The request for the tool that starts a chat, as the driver reports it.
     *
     * @param  array<string, string>  $payload
     * @return HookCall
     */
    private static function startOfChat(array $payload): HookCall
    {
        return self::requestFor('chats_create', $payload);
    }

    /**
     * The request for the tool of the journal, as the driver reports it.
     *
     * @param  string  $tool
     * @param  array<string, string>  $payload
     * @return HookCall
     */
    private static function requestFor(string $tool, array $payload): HookCall
    {
        return new HookCall(
            'PreToolUse',
            $payload,
            ToolType::Journal,
            toolName: new Some("mcp__journal__{$tool}"),
            shellCall: None::create(),
            toolSummary: None::create(),
        );
    }
}
