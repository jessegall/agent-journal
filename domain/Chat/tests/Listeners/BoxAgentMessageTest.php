<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\Some;
use Domain\Chat\Data\TalkEntryData;
use Domain\Chat\Data\ChatEntryData;
use Domain\Chat\Entries\ChatEntryPager;
use Domain\Chat\Entries\ChatEntryReader;
use Domain\Chat\Http\Cards\StartedAgentsCard;
use Domain\Chat\Listeners\BoxAgentMessage;
use Domain\Chat\Tests\Support\OpensCards;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Dto\MessageCopy;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(BoxAgentMessage::class)]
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

    public function test_narration_makes_no_mark(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $copy = new Some(MessageCopy::narration());
        $shared = $this->sharedId;

        $this->asActor($this->agent, static fn () => $inboxes->send($shared, 'I open the tests.', copy: $copy));

        $this->assertDatabaseCount('chat_marks', 0);
    }

    public function test_a_message_and_its_answer_make_two_marks_in_both_chats(): void
    {
        $this->write($this->agent, $this->sharedId, 'Do the **tests** pass?');
        $this->write($this->other, $this->sharedId, 'All but two.');

        foreach ([$this->chatId, $this->secondChatId] as $chatId) {
            [$message, $answer] = $this->entriesIn($chatId);

            $this->assertSame(['Do the tests pass?', 'All but two.'], [$message->text, $answer->text]);
            $this->assertSame(
                [$this->agent->actorId(), $this->other->actorId()],
                [$message->actorId, $answer->actorId],
            );
            $this->assertSame($message->message->between, $answer->message->between);
        }

        [$message] = $this->entriesIn($this->chatId);
        [$received] = $this->entriesIn($this->secondChatId);

        $this->assertFalse($message->message->isByAssignee);
        $this->assertTrue($received->message->isByAssignee);
    }

    public function test_a_mark_from_before_shows_the_message_it_began_with(): void
    {
        $this->write($this->agent, $this->sharedId, 'Do the tests pass?');

        [$entry] = $this->entriesIn($this->chatId);

        $this->write($this->other, $this->sharedId, 'All but two.');

        $this->assertSame($entry->text, $this->entriesIn($this->chatId)[0]->text);
    }

    public function test_a_message_a_user_reads_in_its_own_chat_makes_no_mark(): void
    {
        $this->write($this->agent, $this->chatId, 'Done.');
        $this->write($this->user, $this->chatId, 'Thanks.');

        $this->assertSame([], $this->entriesIn($this->chatId));
    }

    public function test_an_agent_that_is_written_to_is_no_child_of_the_chat(): void
    {
        $this->write($this->agent, $this->sharedId, 'Do the tests pass?');

        $this->assertSame([], $this->cardIn($this->chatId, StartedAgentsCard::class)['items']['items']);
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
