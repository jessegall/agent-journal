<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Access\Exceptions\ActorNotAllowed;
use App\Actors\ActorReference;
use App\Agents\Commands\DeliverClosingWords\DeliverClosingWordsCommand;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use App\Messages\Models\Message;
use App\Resolvers\Agents\AgentResolver;
use App\States\Data\StackTarget;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\TestCase;

/**
 * A subagent's closing words go, in its own name, into the inbox it shares with its parent; an agent no other agent
 * dispatched shares them with no one.
 */
#[TestsCommand(DeliverClosingWordsCommand::class)]
final class DeliverClosingWordsTest extends TestCase
{
    use CommitsHookRecords;

    private const string BRIEF = 'Read the code.';

    private const array TABLES = ['agent_stacks', 'shell_receipts'];

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->installProfiles()->installInboxes()->agent('Lead')->subagent('Lead', 'Reader', self::BRIEF);
    }

    public function test_a_subagents_closing_words_go_from_it_into_the_inbox_it_shares_with_its_parent(): void
    {
        $words = 'Counted to five.';
        $this->journal->runAs('Reader', $this->sharing('Reader', $words));

        $reader = $this->journal->agentCalled('Reader');
        $messages = $this->messagesIn($reader->parentInbox()->get()->id);

        $this->assertSame([self::BRIEF, $words], array_column($messages, 'body'));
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
        $inboxId = $this->journal->agentCalled('Reader')->parentInbox()->get()->id;

        $words = 'The code reads well.';
        $this->journal->runAs('Lead', $this->sharing('Lead', $this->replyIn($inboxId, $words)));

        $messages = $this->messagesIn($inboxId);
        $lead = ActorReference::of($this->journal->agentCalled('Lead'));

        $this->assertSame([self::BRIEF, $words], array_column($messages, 'body'));
        $this->assertSame($messages[0]->id, $messages[1]->target_message_id);
        $this->assertTrue($messages[1]->sender->isSameAs($lead));
    }

    public function test_tagged_closing_words_are_left_out_when_the_agent_already_replied_through_the_tool(): void
    {
        $inboxId = $this->journal->agentCalled('Reader')->parentInbox()->get()->id;
        $words = 'Reading it now.';
        $this->journal->runAs('Reader', new SendMessageCommand($inboxId, $words, 1));

        $this->journal->runAs('Reader', $this->sharing('Reader', $this->replyIn($inboxId, $words)));

        $this->assertSame([self::BRIEF, $words], array_column($this->messagesIn($inboxId), 'body'));
    }

    public function test_a_tag_naming_an_inbox_the_agent_is_not_in_is_refused(): void
    {
        $inboxId = $this->journal->inboxCalled('Owner')->id;

        $this->expectException(ActorNotAllowed::class);

        $this->journal->runAs('Reader', $this->sharing('Reader', $this->replyIn($inboxId, 'Done.')));
    }

    private function sharing(string $agent, string $closingWords): DeliverClosingWordsCommand
    {
        $agentId = $this->journal->agentCalled($agent)->id;
        $session = AgentResolver::one($agentId)->resolve()->latestSession;

        return new DeliverClosingWordsCommand(new StackTarget($agentId, $session->id), $closingWords);
    }

    /**
     * @return list<Message>
     */
    private function messagesIn(string $inboxId): array
    {
        return array_values(Message::query()->inInbox($inboxId)->inNumberOrder()->get()->all());
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }

    /**
     * The words as a tagged reply to the first message of the inbox.
     */
    private function replyIn(string $inboxId, string $words): string
    {
        $inbox = strtoupper($inboxId);

        return "![reply:inbox={$inbox},message=1] {$words}";
    }
}
