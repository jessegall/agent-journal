<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Actors\ActorReference;
use App\Agents\Commands\ShareClosingWords\ShareClosingWordsCommand;
use App\Agents\Models\AgentSession;
use App\Inboxes\Models\Inbox;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use App\Messages\Exceptions\InboxUnavailable;
use App\Messages\Models\Message;
use App\States\Data\StackTarget;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\TestCase;

/**
 * A subagent's closing words go, in its own name, into the inbox it shares with its parent; an agent no other agent
 * dispatched shares them with no one.
 */
#[TestsCommand(ShareClosingWordsCommand::class)]
final class ShareClosingWordsTest extends TestCase
{
    use CommitsHookRows;

    private const array TABLES = ['agent_stacks', 'shell_receipts'];

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->installProfiles()->installInboxes()->agent('Lead')->subagent('Lead', 'Reader');
    }

    public function test_a_subagents_closing_words_go_from_it_into_the_inbox_it_shares_with_its_parent(): void
    {
        $this->journal->runAs('Reader', $this->sharing('Reader', 'Counted to five.'));

        $reader = $this->journal->agentCalled('Reader');
        $messages = $this->messagesIn($reader->findInboxSharedWithParent()->id);

        $this->assertSame(['Read the code.', 'Counted to five.'], array_column($messages, 'body'));
        $this->assertTrue($messages[1]->sender->isSameAs(ActorReference::of($reader)));
    }

    public function test_a_root_agents_closing_words_go_nowhere(): void
    {
        $before = Message::query()->count();

        $this->journal->runAs('Lead', $this->sharing('Lead', 'All done.'));

        $this->assertSame($before, Message::query()->count());
    }

    public function test_tagged_closing_words_reply_to_their_message_without_the_tag(): void
    {
        $inboxId = $this->journal->agentCalled('Reader')->findInboxSharedWithParent()->id;

        $this->journal->runAs('Lead', $this->sharing('Lead', "[reply:{$inboxId}:1] The code reads well."));

        $messages = $this->messagesIn($inboxId);
        $lead = ActorReference::of($this->journal->agentCalled('Lead'));

        $this->assertSame(['Read the code.', 'The code reads well.'], array_column($messages, 'body'));
        $this->assertSame($messages[0]->id, $messages[1]->target_message_id);
        $this->assertTrue($messages[1]->sender->isSameAs($lead));
    }

    public function test_tagged_closing_words_are_left_out_when_the_agent_already_replied_through_the_tool(): void
    {
        $inboxId = $this->journal->agentCalled('Reader')->findInboxSharedWithParent()->id;
        $this->journal->runAs('Reader', new SendMessageCommand($inboxId, 'Reading it now.', 1));

        $this->journal->runAs('Reader', $this->sharing('Reader', "[reply:{$inboxId}:1] Reading it now."));

        $this->assertSame(['Read the code.', 'Reading it now.'], array_column($this->messagesIn($inboxId), 'body'));
    }

    public function test_a_tag_naming_an_inbox_the_agent_is_not_in_is_refused(): void
    {
        $inboxId = Inbox::findPersonalOf($this->journal->actorCalled('Owner'))->id;

        $this->expectException(InboxUnavailable::class);

        $this->journal->runAs('Reader', $this->sharing('Reader', "[reply:{$inboxId}:1] Done."));
    }

    private function sharing(string $agent, string $closingWords): ShareClosingWordsCommand
    {
        $agentId = $this->journal->agentCalled($agent)->id;
        $session = AgentSession::findLatestOf($agentId);

        return new ShareClosingWordsCommand(new StackTarget($agentId, $session->id), $closingWords);
    }

    /**
     * @return list<Message>
     */
    private function messagesIn(string $inboxId): array
    {
        return array_values(Message::query()->inInbox($inboxId)->inNumberOrder()->get()->all());
    }
}
