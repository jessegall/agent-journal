<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\States;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Enums\HookType;
use App\Engine\Testing\Attributes\StateTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\States\MessagesState;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Turns\InboxSubject;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\InboxesApi;
use Illuminate\Support\Facades\Queue;
use Override;
use PhpOption\None;

#[StateTest(MessagesState::class)]
final class MessagesStateTest extends EngineTestCase
{
    use SeedsAccounts;

    private const string TEXT = 'Use the blue one.';

    private Actor $agent;

    private string $inboxId;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake([ReplyToMessage::class]);

        $user = $this->actor();

        $this->agent = $this->agentActor();

        $inbox = $this->inboxes()->create(CreateInboxData::from(['label' => 'Talk']), [$user, $this->agent]);

        $this->inboxId = $inbox->id;
    }

    public function test_a_message_written_during_the_turn_reaches_the_agent_with_its_next_tool(): void
    {
        $this->startTurnIn($this->inboxId);

        $this->write($this->inboxId);

        $first = $this->listen(HookType::ToolFinished);
        $second = $this->listen(HookType::ToolFinished);

        $this->assertStringContainsString(self::TEXT, $first->context);
        $this->assertStringNotContainsString(self::TEXT, $second->context);
        $this->assertSame([], $this->inboxes()->unreadMessageIdsOf($this->inboxId, $this->agent));
    }

    public function test_a_message_that_came_after_the_last_tool_keeps_the_agent_working(): void
    {
        $this->startTurnIn($this->inboxId);

        $this->write($this->inboxId);

        $first = $this->listen(HookType::StopRequested);
        $second = $this->listen(HookType::StopRequested);

        $this->assertSame(HookDecision::Deny, $first->decision);
        $this->assertStringContainsString(self::TEXT, $first->reason->get());
        $this->assertNotSame(HookDecision::Deny, $second->decision);
    }

    public function test_a_message_in_another_inbox_waits_for_a_turn_there(): void
    {
        $second = $this->inboxes()->create(CreateInboxData::from(['label' => 'Second']), [
            $this->actor(),
            $this->agent,
        ]);

        $this->startTurnIn($this->inboxId);

        $this->write($second->id);

        $response = $this->listen(HookType::ToolFinished);

        $this->assertStringNotContainsString(self::TEXT, $response->context);
        $this->assertCount(1, $this->inboxes()->unreadMessageIdsOf($second->id, $this->agent));
    }

    public function test_a_message_written_while_no_turn_runs_is_left_for_its_turn(): void
    {
        $this->write($this->inboxId);

        $this->assertStringNotContainsString(self::TEXT, $this->listen(HookType::ToolFinished)->context);
    }

    private function startTurnIn(string $inboxId): void
    {
        $this->dispatch(new CreateDriverRunCommand($this->agent->getKey(), InboxSubject::of($inboxId), DriverRun::hashOf('token'), StreamJsonDriver::class, None::create()));
    }

    private function write(string $inboxId): void
    {
        $this->inboxes()->createMessage($inboxId, CreateMessageData::from(['body' => self::TEXT]));
    }

    private function listen(HookType $type): HookResponse
    {
        $call = new HookCall($type->value, 'Bash', None::create(), [], ToolType::Shell, None::create());

        return $this->asActor($this->agent, fn () => $this->dispatch(new ListenHookCommand($this->agent->getKey(), $call)));
    }

    private function inboxes(): InboxesApi
    {
        return $this->domain(InboxesApi::class);
    }
}
