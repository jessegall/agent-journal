<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\States;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Drivers\JournalPrompt;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Enums\HookType;
use App\Engine\Testing\Attributes\StateTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Agents\Commands\HoldAgentNotice\HoldAgentNoticeCommand;
use Domain\Core\Agents\Data\HoldAgentNoticeData;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\States\HeldNoticesState;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Commands\DeleteMessage\DeleteMessageCommand;
use Domain\Core\Inboxes\Commands\RemoveInboxMember\RemoveInboxMemberCommand;
use Domain\Core\Inboxes\Contracts\Inboxes;
use Illuminate\Support\Facades\Queue;

#[StateTest(HeldNoticesState::class)]
final class HeldNoticesStateTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_held_work_wakes_the_program_once_and_comes_at_its_next_tool(): void
    {
        $actorId = $this->agentActor()->getKey();

        $data = HoldAgentNoticeData::from([
            'source' => 'message:7',
            'text' => 'Message 7 waits for you.',
        ]);

        $this->assertTrue($this->wakeOf($actorId)->context->isEmpty());

        $this->dispatch(new HoldAgentNoticeCommand($actorId, $data));

        $this->assertSame(JournalPrompt::of(__('agents.states.held_notices.wake')), $this->wakeOf($actorId)->context->getOrElse(''));
        $this->assertTrue($this->wakeOf($actorId)->context->isEmpty());
        $this->assertStringContainsString($data->text, $this->toolRequestOf($actorId)->context->getOrElse(''));
        $this->assertTrue($this->wakeOf($actorId)->context->isEmpty());
    }

    public function test_a_wake_the_program_never_took_is_sent_again_after_a_minute(): void
    {
        $actorId = $this->agentActor()->getKey();

        $data = HoldAgentNoticeData::from([
            'source' => 'message:7',
            'text' => 'Message 7 waits for you.',
        ]);

        $this->dispatch(new HoldAgentNoticeCommand($actorId, $data));

        $wake = JournalPrompt::of(__('agents.states.held_notices.wake'));

        $this->assertSame($wake, $this->wakeOf($actorId)->context->getOrElse(''));

        $this->travel(30)->seconds();

        $this->assertTrue($this->wakeOf($actorId)->context->isEmpty());

        $this->travel(31)->seconds();

        $this->assertSame($wake, $this->wakeOf($actorId)->context->getOrElse(''));
    }

    public function test_held_work_of_a_deleted_message_is_let_go(): void
    {
        Queue::fake([ReplyToMessage::class]);

        $agent = $this->agentActor();
        $inboxes = $this->domain(Inboxes::class);
        $inbox = $inboxes->create(label: 'Talk', members: [$this->actor(), $agent]);
        $message = $inboxes->send($inbox->id, 'Hello');

        $data = HoldAgentNoticeData::from([
            'source' => "message:{$message->id}",
            'text' => 'A message waits for you.',
            'inboxId' => $inbox->id,
        ]);

        $this->dispatch(new HoldAgentNoticeCommand($agent->getKey(), $data));
        $this->dispatch(new DeleteMessageCommand($inbox->id, $message->id));

        $this->assertStringNotContainsString(
            $data->text,
            $this->toolRequestOf($agent->getKey())->context->getOrElse(''),
        );
    }

    public function test_held_work_of_an_inbox_the_actor_left_is_let_go(): void
    {
        Queue::fake([ReplyToMessage::class]);

        $agent = $this->agentActor();
        $inboxes = $this->domain(Inboxes::class);
        $inbox = $inboxes->create(label: 'Talk', members: [$this->actor(), $agent]);
        $message = $inboxes->send($inbox->id, 'Hello');

        $data = HoldAgentNoticeData::from([
            'source' => "message:{$message->id}",
            'text' => 'A message waits for you.',
            'inboxId' => $inbox->id,
        ]);

        $this->dispatch(new HoldAgentNoticeCommand($agent->getKey(), $data));

        $this->dispatch(new RemoveInboxMemberCommand($inbox->id, $agent->getKey()));

        $this->assertStringNotContainsString(
            $data->text,
            $this->toolRequestOf($agent->getKey())->context->getOrElse(''),
        );
    }

    /**
     * The answer to the waiter beside the actor's program asking whether work waits.
     */
    private function wakeOf(string $actorId): HookResponse
    {
        return $this->dispatch(new ListenHookCommand($actorId, HookCall::ofHookType(HookType::WakeRequested)));
    }

    /**
     * The answer to the actor's program asking to use the shell.
     */
    private function toolRequestOf(string $actorId): HookResponse
    {
        $call = new HookCall(
            'PreToolUse',
            [],
            ToolType::Shell,
            toolName: new Some('Bash'),
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        return $this->dispatch(new ListenHookCommand($actorId, $call));
    }
}
