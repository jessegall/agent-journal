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
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\Support\EngineTestCase;

#[CoversClass(ChatRootState::class)]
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

    /**
     * The request for the tool that starts a chat, as the driver reports it.
     *
     * @param  array<string, string>  $payload
     * @return HookCall
     */
    private static function startOfChat(array $payload): HookCall
    {
        return new HookCall(
            'PreToolUse',
            $payload,
            ToolType::Journal,
            toolName: new Some('mcp__journal__chats_create'),
            shellCall: None::create(),
            toolSummary: None::create(),
        );
    }
}
