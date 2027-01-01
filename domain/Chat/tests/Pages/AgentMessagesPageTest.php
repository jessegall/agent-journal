<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Pages;

use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\Contracts\CurrentActor;
use Domain\Chat\Data\ChatEntryData;
use Domain\Chat\Data\TalkEntryData;
use Domain\Chat\Entries\ChatEntryPager;
use Domain\Chat\Entries\ChatEntryReader;
use Domain\Chat\Http\Pages\AgentMessagesPage;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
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
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AgentMessagesPage::class)]
final class AgentMessagesPageTest extends EngineTestCase
{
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

    public function test_an_inbox_without_a_mark_does_not_open_beside_the_chat(): void
    {
        $this->assertThrows(fn () => $this->get($this->besideChat()), NotFoundHttpException::class);
    }

    public function test_the_card_opens_the_messages_beside_the_chat(): void
    {
        $this->write($this->agent, $this->sharedId, 'Do the tests pass?');

        $inShared = MessageFilters::inInbox($this->sharedId);
        $messageId = $this->domain(InboxesApi::class)->findMessages($inShared, new MessageHeaders())->sole()->id;
        $opened = $this->entriesIn($this->chatId)[0]->href;

        $this->assertSame("{$this->besideChat()}/{$messageId}", $opened);

        $this->get($opened)->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page
            ->where('openedPanelMessageId', $messageId)
            ->where('agentMessages.messages.0.text', 'Do the tests pass?')
            ->where('agentMessages.messages.0.isOwn', true)
            ->where('agentMessages.reader.title', 'Atlas and Hermes'));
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
        $data = CreateAgentData::new(
            driver: new CodexAccountProvider()->agentDriver(),
            model: 'gpt-6-luna',
            effort: 'high',
            name: $name,
        );

        $agent = $this->dispatch(new CreateAgentCommand($this->codexAccount($name), $data));
        $actor = $this->app->make(ActorResolver::class)->actorOf($agent->actorId);
        $user = $this->app->make(CurrentActor::class)->actor();
        $inbox = $this->domain(InboxesApi::class)->createFor($user, $name, [$user, $actor]);

        return [$inbox->id, $actor];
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
     * The messages between agents the user sees in the chat, the first first.
     *
     * @param  string  $chatId
     * @return list<TalkEntryData>
     */
    private function entriesIn(string $chatId): array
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
            static fn (ChatEntryData $entry): bool => $entry instanceof TalkEntryData,
        ));
    }
}
