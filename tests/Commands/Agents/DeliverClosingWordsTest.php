<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Access\Exceptions\ActorNotAllowed;
use App\Actors\ActorReference;
use App\Actors\AttentionOrigin;
use App\Agents\Commands\AcceptTurnPrompt\AcceptTurnPromptCommand;
use App\Agents\Commands\DeliverClosingWords\DeliverClosingWordsCommand;
use App\Agents\Commands\StartTurn\StartTurnCommand;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use App\Messages\Models\Message;
use App\Resolvers\Agents\AgentResolver;
use App\Sessions\Data\TurnRequest;
use App\Sessions\Models\SessionTurn;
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

    private const string PROMPT = 'Read your new messages.';

    private const string REPLY = 'Yes, go ahead.';

    private const array TABLES = ['agent_stacks', 'shell_receipts'];

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->installProfiles()->installInboxes()->agent('Lead')->subagent(
            'Lead',
            'Reader',
            self::BRIEF,
        );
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

    public function test_an_untagged_final_replies_in_the_one_inbox_its_turn_carried(): void
    {
        $inbox = $this->journal->agentCalled('Reader')->parentInbox()->get();
        $inboxId = $inbox->id;
        $question = $this->journal->postMessage('Reader', $inbox, 'Is the plan right?');
        $this->startTurnCarrying('Lead', [$question->id]);

        $this->journal->runAs('Lead', $this->sharing('Lead', self::REPLY));

        $reply = array_last($this->messagesIn($inboxId));
        $this->assertSame([self::REPLY, $question->id], [$reply->body, $reply->target_message_id]);
    }

    public function test_an_untagged_final_of_a_turn_carrying_two_inboxes_is_kept_back_and_marked(): void
    {
        $this->journal->agent('Critic')->sharedInbox('Lead', 'Critic');
        $readerInbox = $this->journal->agentCalled('Reader')->parentInbox()->get();
        $criticInbox = $this->journal->sharedInboxOf('Lead', 'Critic');
        $first = $this->journal->postMessage('Reader', $readerInbox, 'Is the plan right?');
        $second = $this->journal->postMessage('Critic', $criticInbox, 'And the tests?');
        $turn = $this->startTurnCarrying('Lead', [$first->id, $second->id]);

        $this->journal->runAs('Lead', $this->sharing('Lead', self::REPLY));

        $shown = [...$this->messagesIn($readerInbox->id), ...$this->messagesIn($criticInbox->id)];
        $bodies = array_column($shown, 'body');
        $this->assertNotContains(self::REPLY, $bodies);
        $this->assertNotNull($turn->refresh()->reply_unrouted_at);
    }

    /**
     * Starts a turn of the agent that carries these messages and hands its prompt in, as the driver's prompt hook does.
     *
     * @param  list<string>  $messageIds
     */
    private function startTurnCarrying(string $agent, array $messageIds): SessionTurn
    {
        $actor = $this->journal->actorCalled($agent);
        $session = AgentResolver::one($actor->id)->resolve()->latestSession;
        $keys = array_map(fn (string $id) => AttentionOrigin::message($id)->keyFor($actor), $messageIds);
        $request = TurnRequest::forSession($session, self::PROMPT, $keys);
        $this->journal->asSystem(new StartTurnCommand($request), 'turn start');
        $this->journal->runAs($agent, new AcceptTurnPromptCommand($session->id, $request->id, self::PROMPT));

        return $session->refresh()->turnOf($request->id)->get();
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
