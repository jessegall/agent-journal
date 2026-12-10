<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Agents;

use App\Actors\ActorReference;
use App\Actors\Contracts\AgentTextRenderer as AgentTextRendererContract;
use App\Agents\Commands\RecordAgentStopped\RecordAgentStoppedCommand;
use App\Agents\Dtos\AgentText;
use App\Messages\Commands\ReadUnreadMessages\ReadUnreadMessagesCommand;
use App\Messages\Models\Message;
use App\Resolvers\Agents\AgentResolver;
use App\States\Data\StackTarget;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\TestCase;

/**
 * An agent's stop after a turn is recorded once: the journal notifies a child's parent in its own inbox once however
 * often the stop is reported; a second stop notifies it again; a root agent's stop notifies no one.
 */
#[TestsCommand(RecordAgentStoppedCommand::class)]
final class RecordAgentStoppedTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = ['agent_stacks', 'shell_receipts', 'agent_stops'];

    private string $childId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->installProfiles()->installInboxes()->agent('Lead')->subagent('Lead', 'Reader');
        $this->childId = $this->journal->agentCalled('Reader')->id;
    }

    public function test_a_childs_stop_notifies_its_parent_once_however_often_it_is_reported(): void
    {
        $stop = $this->stopOf($this->childId, 'turn-1');

        $this->journal->asOwner($stop);
        $this->journal->asOwner($stop);

        $notices = $this->parentNotices();
        $this->assertCount(1, $notices);
        $this->assertSame($this->noticeFor($stop), $notices[0]->body);
        $this->assertTrue($notices[0]->sender->isSameAs(ActorReference::system()));
    }

    public function test_the_parent_reads_the_stop_notice_with_nothing_to_reply_to(): void
    {
        $this->journal->asOwner($this->stopOf($this->childId, 'turn-1'));

        $this->journal->runAs('Lead', new ReadUnreadMessagesCommand());

        $parent = ActorReference::of($this->journal->agentCalled('Lead'));
        $this->assertNull(Message::query()->findOrFail($this->parentNotices()[0]->id)->handlingBy($parent)->getOrElse(null));
    }

    public function test_a_second_stop_notifies_the_parent_again(): void
    {
        $this->journal->asOwner($this->stopOf($this->childId, 'turn-1'));
        $this->journal->asOwner($this->stopOf($this->childId, 'turn-2'));

        $this->assertCount(2, $this->parentNotices());
    }

    public function test_a_root_agents_stop_notifies_no_one(): void
    {
        $lead = $this->journal->agentCalled('Lead');
        $before = Message::query()->count();

        $this->journal->asOwner($this->stopOf($lead->id, 'turn-1'));

        $this->assertSame($before, Message::query()->count());
    }

    private function stopOf(string $agentId, string $turn): RecordAgentStoppedCommand
    {
        $session = AgentResolver::one($agentId)->resolve()->latestSession;
        $seed = "{$agentId}-{$turn}";
        $turnId = substr(md5($seed), 0, 26);

        return new RecordAgentStoppedCommand(stack: new StackTarget($agentId, $session->id), turnId: $turnId);
    }

    /**
     * @return list<Message>
     */
    private function parentNotices(): array
    {
        $parent = ActorReference::of($this->journal->agentCalled('Lead'));
        $inbox = $this->journal->inboxes()->defaultOf($parent);

        return array_values(Message::query()->inInbox($inbox->id)->inNumberOrder()->get()->all());
    }

    private function noticeFor(RecordAgentStoppedCommand $stop): string
    {
        $notice = AgentText::of('core.subagents.stopped', ['agent' => $stop->stack->agentId, 'session' => $stop->stack->sessionId]);

        return $this->app->make(AgentTextRendererContract::class)->render($notice);
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }
}
