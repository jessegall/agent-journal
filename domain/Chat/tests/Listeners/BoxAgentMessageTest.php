<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Options\Some;
use Domain\Chat\Data\AgentMessageData;
use Domain\Chat\Data\ChatEntryData;
use Domain\Chat\Entries\ChatEntryPager;
use Domain\Chat\Entries\ChatEntryReader;
use Domain\Chat\Enums\ChatEntryType;
use Domain\Chat\Http\Cards\SubagentsCard;
use Domain\Chat\Listeners\BoxAgentMessage;
use Domain\Chat\Tests\Support\OpensCards;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\MessageFilters;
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

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        // The agents only write here; none of them is started.
        Queue::fake([ReplyToMessage::class]);
    }

    public function test_messages_between_agents_share_a_box_until_something_is_written_below_it(): void
    {
        $user = $this->actor();
        [$chatId, $agent] = $this->chatWithAgent('Atlas');
        [$otherChatId, $other] = $this->chatWithAgent('Hermes');
        $shared = $this->domain(InboxesApi::class)->create(label: 'Tests', members: [$agent, $other])->id;

        $this->write($user, $chatId, 'Ask Hermes how the tests go.');
        $this->write($agent, $shared, 'Do the **tests** pass?');
        $this->write($other, $shared, 'All but two.');

        [$box] = $this->boxesIn($chatId);

        $this->assertSame('All but two.', $box->text);
        $this->assertSame($other->actorId(), $box->actorId);
        $this->assertSame('Do the tests pass?', self::heldBy($box)->previous->get()->text);
        $this->assertSame(2, self::heldBy($box)->count);
        $this->assertTrue(self::heldBy($box)->isLast);

        $this->write($agent, $chatId, 'Two tests fail.');
        $this->write($agent, $shared, 'Which two?');

        [$older, $newer] = $this->boxesIn($chatId);

        $this->assertSame(['All but two.', 'Which two?'], [$older->text, $newer->text]);
        $this->assertSame([2, 1], [self::heldBy($older)->count, self::heldBy($newer)->count]);
        $this->assertSame([false, true], [self::heldBy($older)->isLast, self::heldBy($newer)->isLast]);
        $this->assertCount(1, $this->boxesIn($otherChatId));
    }

    public function test_a_message_a_user_reads_in_its_own_chat_makes_no_box(): void
    {
        $user = $this->actor();
        [$chatId, $agent] = $this->chatWithAgent('Atlas');

        $this->write($agent, $chatId, 'Done.');
        $this->write($user, $chatId, 'Thanks.');

        $this->assertSame([], $this->boxesIn($chatId));
    }

    public function test_the_box_opens_the_messages_beside_the_chat_and_no_other_inbox_does(): void
    {
        $this->actor();

        [$chatId, $agent] = $this->chatWithAgent('Atlas');
        [, $other] = $this->chatWithAgent('Hermes');
        $shared = $this->domain(InboxesApi::class)->create(label: 'Tests', members: [$agent, $other])->id;

        $address = route('chats.agent-messages.show', ['inbox' => $chatId, 'record' => $shared]);

        $this->assertThrows(fn () => $this->get($address), NotFoundHttpException::class);

        $this->write($agent, $shared, 'Do the tests pass?');

        $opened = $this->boxesIn($chatId)[0]->href->get();
        $inShared = MessageFilters::inInbox($shared);
        $messageId = $this->domain(InboxesApi::class)->messageHeaders($inShared)->sole()->id;

        $this->assertSame("{$address}?at={$messageId}", $opened);

        $this->get($opened)->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page
            ->where('agentMessages.entries.items.0.text', 'Do the tests pass?')
            ->where('agentMessages.ownActorIds', [$agent->actorId()])
            ->where('agentMessages.reader.title', 'Atlas and Hermes'));

        $this->assertSame([], $this->cardIn($chatId, SubagentsCard::class)['items']['items']);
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

        return [
            $conversation->inbox->id,
            $this->app->make(ActorResolver::class)->actorOf($conversation->agentActorId),
        ];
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
     * @return list<ChatEntryData>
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
            static fn (ChatEntryData $entry): bool => $entry->type->is(ChatEntryType::AgentMessage),
        ));
    }

    /**
     * @param  ChatEntryData  $box
     * @return AgentMessageData
     */
    private static function heldBy(ChatEntryData $box): AgentMessageData
    {
        return $box->agentMessage->get();
    }
}
