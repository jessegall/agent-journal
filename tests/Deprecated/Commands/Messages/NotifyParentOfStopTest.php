<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Messages;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Contracts\AgentTextRenderer;
use App\Agents\Dtos\AgentText;
use App\Messages\Commands\NotifyParentOfStop\NotifyParentOfStopCommand;
use App\Messages\Models\Message;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\TestCase;

/**
 * The journal notifies a parent in its own inbox that its child stopped, in the journal's words and never the child's.
 */
#[TestsCommand(NotifyParentOfStopCommand::class)]
final class NotifyParentOfStopTest extends TestCase
{
    use CommitsHookRecords;

    /**
     * Dispatching the child commits for real, so these tables are emptied around each test.
     */
    private const array TABLES = ['agent_stacks', 'shell_receipts', 'agent_stops'];

    private const string TRUSTED_ENTRY = 'child stopped';

    public function test_the_parent_gets_one_notice_written_by_the_journal(): void
    {
        $this->journal->owner()->installProfiles()->installInboxes()->agent('Lead')->subagent('Lead', 'Reader');
        $lead = $this->journal->agentCalled('Lead');
        $reader = $this->journal->agentCalled('Reader');
        $session = $this->journal->sessionOf('Reader');
        $notice = new NotifyParentOfStopCommand($lead->id, $reader->id, $session->id);

        $messageId = $this->journal->asSystem($notice, self::TRUSTED_ENTRY)->get();

        $message = Message::query()->findOrFail($messageId->id);
        $inbox = $this->journal->inboxes()->defaultOf(ActorReference::of($lead));
        $text = AgentText::of('core.subagents.stopped', ['agent' => $reader->id, 'session' => $session->id]);
        $this->assertSame($inbox->id, $message->inbox_id);
        $this->assertSame($this->app->make(AgentTextRenderer::class)->render($text), $message->body);
        $this->assertTrue($message->sender->isSameAs(ActorReference::system()));
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }
}
