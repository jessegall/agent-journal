<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Options\Some;
use Domain\Chat\Data\AgentMessageData;
use Domain\Chat\Data\AgentMessageEntryData;
use Domain\Chat\Data\ChatEntryData;
use Domain\Chat\Entries\ChatEntryPager;
use Domain\Chat\Entries\ChatEntryReader;
use Domain\Chat\Http\Cards\StartedAgentsCard;
use Domain\Chat\Listeners\BoxAgentMessage;
use Domain\Chat\Tests\Support\OpensCards;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(BoxAgentMessage::class)]
final class BoxAgentMessageTest extends EngineTestCase
{
    use OpensCards;
    use SeedsAccounts;
    use SeedsInbox;

    private Actor $user;

    private Actor $agent;

    private Actor $other;

    private string $chatId;

    private string $secondChatId;

    /**
     * The inbox the two agents share.
     */
    private string $sharedId;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        // The agents only write here; none of them is started.
        Queue::fake([ReplyToMessage::class]);

        $this->user = $this->actor();

        [$this->chatId, $this->agent] = $this->chatWithAgent('Atlas');
        [$this->secondChatId, $this->other] = $this->chatWithAgent('Hermes');

        $this->sharedId = $this->openInbox('Tests', [$this->agent, $this->other])
            ->id;
    }

    public function test_messages_between_agents_share_a_box(): void
    {
        $this->write($this->user, $this->chatId, 'Ask Hermes how the tests go.');
        $this->write($this->agent, $this->sharedId, 'Do the **tests** pass?');
        $this->write($this->other, $this->sharedId, 'All but two.');

        [$box] = $this->boxesIn($this->chatId);

        $this->assertSame('All but two.', $box->text);
        $this->assertSame($this->other->actorId(), $box->actorId);
        $this->assertSame('Do the tests pass?', self::heldBy($box)->previous->get()->text);
        $this->assertSame(2, self::heldBy($box)->count);
        $this->assertTrue(self::heldBy($box)->isLast);
    }

    public function test_a_message_after_something_written_below_the_box_gets_a_new_box(): void
    {
        $this->write($this->agent, $this->sharedId, 'Do the tests pass?');
        $this->write($this->other, $this->sharedId, 'All but two.');
        $this->write($this->agent, $this->chatId, 'Two tests fail.');
        $this->write($this->agent, $this->sharedId, 'Which two?');

        [$older, $newer] = $this->boxesIn($this->chatId);

        $this->assertSame(['All but two.', 'Which two?'], [$older->text, $newer->text]);
        $this->assertSame([2, 1], [self::heldBy($older)->count, self::heldBy($newer)->count]);
        $this->assertSame([false, true], [self::heldBy($older)->isLast, self::heldBy($newer)->isLast]);
        $this->assertCount(1, $this->boxesIn($this->secondChatId));
    }

    public function test_a_message_a_user_reads_in_its_own_chat_makes_no_box(): void
    {
        $this->write($this->agent, $this->chatId, 'Done.');
        $this->write($this->user, $this->chatId, 'Thanks.');

        $this->assertSame([], $this->boxesIn($this->chatId));
    }

    public function test_an_inbox_without_a_box_does_not_open_beside_the_chat(): void
    {
        $this->assertThrows(fn () => $this->get($this->besideChat()), NotFoundHttpException::class);
    }

    public function test_the_box_opens_the_messages_beside_the_chat(): void
    {
        $this->write($this->agent, $this->sharedId, 'Do the tests pass?');

        $inShared = MessageFilters::inInbox($this->sharedId);
        $messageId = $this->domain(InboxesApi::class)->findMessages($inShared, new MessageHeaders())->sole()->id;
        $opened = $this->boxesIn($this->chatId)[0]->href;

        $this->assertSame("{$this->besideChat()}?at={$messageId}", $opened);

        $this->get($opened)->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page
            ->where('agentMessages.messages.0.text', 'Do the tests pass?')
            ->where('agentMessages.messages.0.isOwn', true)
            ->where('agentMessages.reader.title', 'Atlas and Hermes'));
    }

    public function test_an_agent_that_is_written_to_is_no_child_of_the_chat(): void
    {
        $this->write($this->agent, $this->sharedId, 'Do the tests pass?');

        $this->assertSame([], $this->cardIn($this->chatId, StartedAgentsCard::class)['items']['items']);
    }

    /**
     * The address of the shared inbox beside the chat.
     */
    private function besideChat(): string
    {
        return route('chats.agent-messages.show', [
            'inbox' => $this->chatId,
            'record' => $this->sharedId,
        ], absolute: false);
    }

    /**
     * A chat of the user with a new agent, and that agent.
     *
     * @param  string  $name
     * @return array{string, Actor}
     */
    private function chatWithAgent(string $name): array
    {
        $conversation = $this->domain(AgentsApi::class)->startConversation(
            $this->codexAccount($name),
            label: $name,
            driver: new CodexAccountProvider()->agentDriver(),
            model: 'gpt-6-luna',
            effort: 'high',
            name: new Some($name),
        );

        return [$conversation->inbox->id, $this->app->make(ActorResolver::class)->actorOf($conversation->agentActorId)];
    }

    /**
     * @param  Actor  $writer
     * @param  string  $inboxId
     * @param  string  $text
     * @return void
     */
    private function write(Actor $writer, string $inboxId, string $text): void
    {
        $this->travel(1)->seconds();

        $this->asActor($writer, fn () => $this->domain(InboxesApi::class)->send($inboxId, $text));
    }

    /**
     * The boxes the user sees in the chat, the first first.
     *
     * @param  string  $chatId
     * @return list<AgentMessageEntryData>
     */
    private function boxesIn(string $chatId): array
    {
        $chat = $this->domain(InboxesApi::class)
            ->findMany(InboxFilters::all()->withMembers()->only([$chatId]))
            ->sole();

        $entries = $this->app->make(ChatEntryReader::class)->listOf(
            $chat,
            $this->app->make(ChatEntryPager::class)->newest($chat),
        );

        return array_values(array_filter(
            $entries->items,
            static fn (ChatEntryData $entry): bool => $entry instanceof AgentMessageEntryData,
        ));
    }

    /**
     * @param  AgentMessageEntryData  $box
     * @return AgentMessageData
     */
    private static function heldBy(AgentMessageEntryData $box): AgentMessageData
    {
        return $box->box;
    }
}
