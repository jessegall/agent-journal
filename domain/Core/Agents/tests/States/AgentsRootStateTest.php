<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\States;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Enums\HookType;
use App\Engine\Testing\Attributes\StateTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Agents\Commands\HoldAgentNotice\HoldAgentNoticeCommand;
use Domain\Core\Agents\Data\HoldAgentNoticeData;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\States\AgentsRootState;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Commands\DeleteMessage\DeleteMessageCommand;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\InboxesApi;
use Illuminate\Support\Facades\Queue;
use PhpOption\None;

#[StateTest(AgentsRootState::class)]
final class AgentsRootStateTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_a_stopped_turn_ends_at_its_next_tool_call_once(): void
    {
        $actorId = $this->agentActor()->getKey();
        $run = $this->dispatch(new CreateDriverRunCommand($actorId, 'inbox:chat', DriverRun::hashOf('token'), driver: StreamJsonDriver::class, workingFolder: None::create()));

        $this->dispatch(new StopDriverRunCommand($run->id));

        $stopped = $this->toolRequestOf($actorId);
        $next = $this->toolRequestOf($actorId);

        $this->assertSame([HookDecision::Stop, HookDecision::Neutral], [$stopped->decision, $next->decision]);
    }

    public function test_a_new_turn_forgets_a_stop_requested_for_before_it(): void
    {
        $actorId = $this->agentActor()->getKey();
        $run = $this->dispatch(new CreateDriverRunCommand($actorId, 'inbox:chat', DriverRun::hashOf('token'), driver: StreamJsonDriver::class, workingFolder: None::create()));

        $this->dispatch(new StopDriverRunCommand($run->id));

        $call = new HookCall('SessionStart', '', None::create(), [], ToolType::Other, None::create());

        $this->dispatch(new ListenHookCommand($actorId, $call));

        $reply = $this->toolRequestOf($actorId);

        $this->assertSame(HookDecision::Neutral, $reply->decision);
    }

    public function test_held_work_wakes_the_program_once_and_comes_at_its_next_tool(): void
    {
        $actorId = $this->agentActor()->getKey();
        $data = HoldAgentNoticeData::from(['source' => 'message:7', 'text' => 'Message 7 waits for you.']);

        $this->assertSame('', $this->wakeOf($actorId)->context);

        $this->dispatch(new HoldAgentNoticeCommand($actorId, $data));

        $this->assertSame(__('agents.states.root.wake'), $this->wakeOf($actorId)->context);
        $this->assertSame('', $this->wakeOf($actorId)->context);
        $this->assertStringContainsString($data->text, $this->toolRequestOf($actorId)->context);
        $this->assertSame('', $this->wakeOf($actorId)->context);
    }

    public function test_held_work_of_a_deleted_message_is_let_go(): void
    {
        Queue::fake([ReplyToMessage::class]);

        $agent = $this->agentActor();
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(CreateInboxData::from(['label' => 'Talk']), [$this->actor(), $agent]);
        $message = $inboxes->createMessage($inbox->id, CreateMessageData::from(['body' => 'Hello']));

        $data = HoldAgentNoticeData::from([
            'source' => "message:{$message->id}",
            'text' => 'A message waits for you.',
            'inboxId' => $inbox->id,
        ]);

        $this->dispatch(new HoldAgentNoticeCommand($agent->getKey(), $data));
        $this->dispatch(new DeleteMessageCommand($inbox->id, $message->id));

        $this->assertStringNotContainsString($data->text, $this->toolRequestOf($agent->getKey())->context);
    }

    public function test_held_work_of_an_inbox_the_actor_left_is_let_go(): void
    {
        Queue::fake([ReplyToMessage::class]);

        $agent = $this->agentActor();
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(CreateInboxData::from(['label' => 'Talk']), [$this->actor(), $agent]);
        $message = $inboxes->createMessage($inbox->id, CreateMessageData::from(['body' => 'Hello']));

        $data = HoldAgentNoticeData::from([
            'source' => "message:{$message->id}",
            'text' => 'A message waits for you.',
            'inboxId' => $inbox->id,
        ]);

        $this->dispatch(new HoldAgentNoticeCommand($agent->getKey(), $data));

        $inboxes->removeMember($inbox->id, $agent);

        $this->assertStringNotContainsString($data->text, $this->toolRequestOf($agent->getKey())->context);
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
        $call = new HookCall('PreToolUse', 'Bash', None::create(), [], ToolType::Shell, None::create());

        return $this->dispatch(new ListenHookCommand($actorId, $call));
    }
}
