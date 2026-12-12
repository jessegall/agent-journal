<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Actors\ActorsStore;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\InboxesStore;
use Domain\Core\Inboxes\States\InboxesRootState;
use PhpOption\None;

#[Tests(InboxesRootState::class)]
final class InboxesRootStateTest extends EngineTestCase
{
    public function test_an_unread_message_holds_writing_tools_after_three_uses_until_it_is_read(): void
    {
        $user = $this->actor();
        $agent = $this->agent();
        $inboxes = $this->domain(InboxesStore::class);
        $inbox = $inboxes->create(CreateInboxData::from(['label' => 'Team']), [$user, $agent]);
        $message = $inboxes->createMessage($inbox->id, CreateMessageData::from(['body' => 'Please look at the socket.']));

        $allowed = [
            $this->tool($agent, ToolType::Write),
            $this->tool($agent, ToolType::Shell),
            $this->tool($agent, ToolType::Write),
        ];

        $held = $this->tool($agent, ToolType::Write);
        $reading = $this->tool($agent, ToolType::Read);
        $this->asActor($agent, fn () => $inboxes->readMessage($inbox->id, $message->id));
        $afterReading = $this->tool($agent, ToolType::Write);

        $this->assertNotContains(HookDecision::Deny, $allowed);
        $this->assertSame(HookDecision::Deny, $held);
        $this->assertNotSame(HookDecision::Deny, $reading);
        $this->assertNotSame(HookDecision::Deny, $afterReading);
    }

    public function test_the_refusal_names_each_waiting_message_with_its_inbox(): void
    {
        $user = $this->actor();
        $agent = $this->agent();
        $inboxes = $this->domain(InboxesStore::class);
        $inbox = $inboxes->create(CreateInboxData::from(['label' => 'Team']), [$user, $agent]);
        $message = $inboxes->createMessage($inbox->id, CreateMessageData::from(['body' => 'Please look at the socket.']));

        foreach (range(1, 3) as $use) {
            $this->tool($agent, ToolType::Write);
        }

        $call = new HookCall('PreToolUse', 'Tool', None::create(), [], ToolType::Write, None::create());
        $refusal = $this->dispatch(new ListenHookCommand($agent->getKey(), $call))->reason->get();

        $this->assertStringContainsString($message->id, $refusal);
        $this->assertStringContainsString($inbox->id, $refusal);
    }

    public function test_the_agent_s_message_holds_nothing(): void
    {
        $this->actor();
        $agent = $this->agent();
        $inboxes = $this->domain(InboxesStore::class);
        $inbox = $inboxes->create(CreateInboxData::from(['label' => 'Notes']), [$agent]);
        $this->asActor($agent, fn () => $inboxes->createMessage($inbox->id, CreateMessageData::from(['body' => 'A note to myself.'])));

        $decisions = [];

        foreach (range(1, 5) as $use) {
            $decisions[] = $this->tool($agent, ToolType::Write);
        }

        $this->assertNotContains(HookDecision::Deny, $decisions);
    }

    /**
     * An agent actor, made beside the signed-in user.
     */
    private function agent(): Actor
    {
        $created = $this->domain(ActorsStore::class)->create();

        return $this->domain(ActorsStore::class)->findOrFail($created->id);
    }

    /**
     * The decision on the agent's request to use a tool of the type.
     */
    private function tool(Actor $agent, ToolType $type): HookDecision
    {
        $call = new HookCall('PreToolUse', 'Tool', None::create(), [], $type, None::create());

        return $this->dispatch(new ListenHookCommand($agent->getKey(), $call))->decision;
    }
}
