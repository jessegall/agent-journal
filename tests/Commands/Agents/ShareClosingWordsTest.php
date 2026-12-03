<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Actors\ActorReference;
use App\Agents\Commands\ShareClosingWords\ShareClosingWordsCommand;
use App\Agents\Models\AgentSession;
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
