<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Drivers\Dto\AgentChoice;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use Domain\Chat\Commands\CreateChatPin\CreateChatPinCommand;
use Domain\Chat\Commands\DeleteChatPin\DeleteChatPinCommand;
use Domain\Chat\Data\CreateChatPinData;
use Domain\Chat\Listeners\PinMessageLinks;
use Domain\Chat\Models\ChatPin;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Dto\OnServer;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\Models\Message;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(PinMessageLinks::class)]
final class PinMessageLinksTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAccounts;

    /**
     * The chat.
     */
    private string $chatId;

    /**
     * The agent of the chat.
     */
    private Actor $agent;

    /**
     * The user of the chat.
     */
    private Actor $user;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        // The agent only writes here; it is not started.
        Queue::fake([ReplyToMessage::class]);

        $this->user = $this->actor();

        $conversation = $this->domain(AgentsApi::class)->start(
            new OnServer(),
            new AgentChoice(new CodexAccountProvider(), 'gpt-6-luna', 'high'),
            'Talk',
            new Some($this->codexAccount('Work')),
        )->conversation();

        $this->chatId = $conversation->inbox->id;
        $this->agent = $this->app->make(ActorResolver::class)->actorOf($conversation->agentActorId);
    }

    public function test_the_links_an_agent_gives_are_pinned_in_their_order_with_the_words_of_the_message(): void
    {
        $this->write(
            $this->agent,
            'See the [**design**](https://design.example/page) and https://www.docs.example/start.',
        );

        $this->assertSame([
            'https://design.example/page' => 'design',
            'https://www.docs.example/start' => 'docs.example',
        ], $this->pins());
    }

    public function test_addresses_of_the_journal_in_code_in_a_quote_and_of_a_user_are_not_pinned(): void
    {
        config(['app.url' => 'https://journal.example']);

        $this->write($this->user, 'Look at https://user.example/page');
        $this->write($this->agent, <<<'TEXT'
            > https://quoted.example/page

            Open http://localhost:54700/chats or https://journal.example/tasks and run `curl https://inline.example`.

            ```sh
            curl https://fenced.example/page
            ```
            TEXT);

        $this->assertSame([], $this->pins());
    }

    public function test_a_link_whose_pin_the_user_closed_is_not_pinned_again(): void
    {
        $this->write($this->agent, 'It is at https://design.example/page');

        $pin = ChatPin::query()->sole();
        $this->asActor($this->user, fn () => $this->dispatch(new DeleteChatPinCommand($this->chatId, $pin->id)));

        $this->write($this->agent, 'As said, https://design.example/page');

        $this->assertSame([], $this->pins());
    }

    public function test_a_new_link_takes_the_place_of_the_oldest_link_and_never_of_a_pinned_message(): void
    {
        $message = $this->write($this->agent, 'Read this first.');
        $pinned = RecordReference::to(Message::class, $message->id)->toText();
        $pin = CreateChatPinData::new('Read this first', $pinned);

        $this->asActor($this->agent, fn () => $this->dispatch(new CreateChatPinCommand($this->chatId, $pin)));

        foreach (range(1, ChatPin::AGENT_PIN_LIMIT + 1) as $number) {
            $this->write($this->agent, "Page {$number}: https://example.org/{$number}");
        }

        $this->assertCount(ChatPin::AGENT_PIN_LIMIT, $this->pins());
        $this->assertArrayNotHasKey('https://example.org/1', $this->pins());
        $this->assertArrayNotHasKey('https://example.org/2', $this->pins());
        $this->assertArrayHasKey('https://example.org/7', $this->pins());
        $this->assertArrayHasKey($pinned, $this->pins());
    }

    public function test_no_more_links_are_looked_up_once_three_new_ones_are_found(): void
    {
        $links = array_map(static fn (int $number): string => "https://example.org/{$number}", range(1, 8));

        $this->write($this->agent, 'It is at https://example.org/1');

        $pin = ChatPin::query()->sole();
        $this->asActor($this->user, fn () => $this->dispatch(new DeleteChatPinCommand($this->chatId, $pin->id)));

        $queries = $this->queriesOn('messages', fn () => $this->write($this->agent, implode(' ', $links)));
        $searches = array_filter($queries, static fn (string $query): bool => str_contains($query, '"body"::text like'));

        $this->assertSame(array_slice($links, 1, 3), array_keys($this->pins()));
        $this->assertCount(4, $searches);
    }

    public function test_the_listener_reads_the_inbox_once_for_all_links_in_a_message(): void
    {
        // The first message of a chat reads it once more, to name it.
        $this->write($this->agent, 'Hello');

        $queries = $this->queriesOn('inboxes', fn () => $this->write(
            $this->agent,
            'https://one.example https://two.example https://three.example',
        ));
        $reads = array_filter(
            $queries,
            static fn (string $query): bool => str_ends_with($query, '"inboxes"."id" = ? limit 1'),
        );

        // The other one finds where the message goes.
        $this->assertCount(2, $reads);
    }

    /**
     * What the pins of the chat open with their words, the first first.
     *
     * @return array<string, string>
     */
    private function pins(): array
    {
        return ChatPin::query()->inInbox($this->chatId)->lastPinnedFirst()->pluck('text', 'destination')->all();
    }

    /**
     * Writes the text in the chat as the actor, a second after what came before.
     */
    private function write(Actor $writer, string $text): MessageHeader
    {
        $this->travel(1)->seconds();

        return $this->asActor($writer, fn () => $this->domain(InboxesApi::class)->send($this->chatId, $text));
    }
}
