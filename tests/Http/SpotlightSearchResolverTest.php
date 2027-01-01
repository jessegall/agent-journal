<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\ActorResolver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Http\AppContext\Resolvers\SpotlightSearchResolver;
use App\Models\User;
use Closure;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Resources\InboxResource;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\TestExtension\Commands\CreateTestNote\CreateTestNoteCommand;
use Domain\TestExtension\Data\CreateNoteData;
use Domain\TestExtension\Http\NotesVisibility;
use Domain\TestExtension\TestExtensionDomain;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;
use Tests\Support\MigratesFixtures;

#[TestSubject(SpotlightSearchResolver::class)]
final class SpotlightSearchResolverTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use MigratesFixtures;
    use SeedsInbox;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->migrateFixtures(new TestExtensionDomain()->migrations());
    }

    public function test_named_records_are_lines_and_texts_inside_records_are_rows_newest_first(): void
    {
        $user = $this->actor();
        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Cobalt task', brief: '')));
        $chat = $this->openInbox('Paint', $user);

        $this->travelTo('2026-03-02 10:00:00');

        $first = $this->say($chat, 'The **cobalt** blue is out.');

        $this->travelTo('2026-03-04 10:00:00');

        $second = $this->say($chat, 'More cobalt arrives.');

        $this->search(['search' => 'cobalt'], function (Collection $search) use ($task, $chat, $first, $second): void {
            $this->assertSame(["task:{$task->id}"], array_column($search['lines'], 'key'));

            $this->assertSame(
                ["inbox:{$chat->id}:{$second}", "inbox:{$chat->id}:{$first}"],
                array_column($search['found'], 'key'),
            );

            $this->assertSame(3, $search['count']);
            $this->assertFalse($search['isCountCapped']);

            [, $older] = $search['found'];

            $this->assertSame('Paint', $older['place']);
            $this->assertSame('Tester', $older['writer']['name']);
            $this->assertSame('The cobalt blue is out.', $older['sentence']);
            $this->assertSame(['cobalt'], $older['words']);
            $this->assertStringStartsWith('2026-03-02T10:00:00', $older['writtenAt']);
            $this->assertSame(route('chats.messages.show', ['inbox' => $chat->id, 'message' => $first]), $older['address']);
        });
    }

    public function test_a_chat_whose_page_is_hidden_from_the_viewer_shows_in_no_line_row_or_count(): void
    {
        $user = $this->actor();
        $chat = $this->openInbox('Cobalt secrets', $user);

        $this->say($chat, 'Cobalt is hidden here.');

        $this->search(['search' => 'cobalt'], function (Collection $search): void {
            $this->assertCount(1, $search['lines']);
            $this->assertCount(1, $search['found']);
        });

        $this->dispatch(new CreateTestNoteCommand(CreateNoteData::new(NotesVisibility::FOCUS)));

        $this->search(['search' => 'cobalt'], function (Collection $search): void {
            $this->assertSame([], $search['lines']);
            $this->assertSame([], $search['found']);
            $this->assertSame(0, $search['count']);
        });

        $this->search(['search' => 'cobalt', 'in' => "inbox:{$chat->id}"], function (Collection $search): void {
            $this->assertSame([], $search['found']);
            $this->assertSame([], $search['offers']);
        });
    }

    public function test_every_message_of_a_chat_is_reachable_and_the_count_stops_at_fifty(): void
    {
        $user = $this->actor();
        $chat = $this->openInbox('Paint', $user);

        $this->fillInbox($chat->id, $user, 70);

        $this->search(['search' => 'Message'], function (Collection $search): void {
            $this->assertCount(20, $search['found']);
            $this->assertSame(50, $search['count']);
            $this->assertTrue($search['isCountCapped']);
            $this->assertTrue($search['hasMore']);
        });

        $this->search(['search' => 'Message', 'shown' => 80], function (Collection $search): void {
            $this->assertCount(70, $search['found']);
            $this->assertFalse($search['hasMore']);
        });
    }

    public function test_the_filters_choose_the_words_the_writer_the_period_and_the_chat(): void
    {
        $user = $this->actor();
        $agent = $this->newAgent();
        $paint = $this->openInbox('Paint', $user, $agent);
        $stock = $this->openInbox('Stock', $user);

        $this->travelTo('2026-03-01 10:00:00');

        $old = $this->say($paint, 'Blue cobalt paint.');

        $this->travelTo('2026-03-10 10:00:00');

        $byAgent = $this->sayAs($agent, $paint, 'Cobalt is ordered, the paint follows.');
        $inStock = $this->say($stock, 'Cobalt on the shelf.');

        $this->assertRows(['search' => 'cobalt paint'], [$old]);
        $this->assertRows(['search' => 'cobalt paint', 'match' => 'all'], [$byAgent, $old]);
        $this->assertRows(['search' => 'cobalt paint', 'match' => 'any'], [$byAgent, $old, $inStock]);
        $this->assertRows(['search' => 'cobalt', 'from' => $agent->actorId()], [$byAgent]);
        $this->assertRows(['search' => 'cobalt', 'from' => 'agent'], [$byAgent]);
        $this->assertRows(['search' => 'cobalt', 'from' => 'person'], [$inStock, $old]);
        $this->assertRows(['search' => 'cobalt', 'before' => '2026-03-05T23:59:59+00:00'], [$old]);
        $this->assertRows(['search' => 'cobalt', 'after' => '2026-03-05', 'in' => "inbox:{$stock->id}"], [$inStock]);

        $mark = $this->app->make(DriverRegistry::class)->markOf(StreamJsonDriver::class);

        $this->search(['search' => 'ordered'], function (Collection $search) use ($mark): void {
            $this->assertSame($mark->markUrl, $search['found'][0]['writer']['mark']['markUrl']);
        });
    }

    public function test_a_document_found_by_its_text_is_a_row_with_its_writer(): void
    {
        $this->actor();

        $values = CreateDocumentData::new('Rates', 'Vat', 'Cobalt is taxed at the low rate.');
        $document = $this->dispatch(new CreateDocumentCommand($values));

        $this->search(['search' => 'cobalt'], function (Collection $search) use ($document): void {
            [$row] = $search['found'];

            $this->assertSame([], $search['lines']);
            $this->assertSame("document:{$document->id}:body", $row['key']);
            $this->assertStringEndsWith('Rates', $row['place']);
            $this->assertSame('Tester', $row['writer']['name']);
            $this->assertSame(route('documents.show', $document->id), $row['address']);
        });
    }

    public function test_nothing_found_offers_the_looser_filters_with_what_each_finds(): void
    {
        $user = $this->actor();
        $chat = $this->openInbox('Paint', $user);

        $this->travelTo('2026-03-01 10:00:00');
        $this->say($chat, 'The delivery note is in.');
        $this->travelTo('2026-03-10 10:00:00');
        $this->say($chat, 'A note about the delivery.');

        $query = ['search' => 'delivery note', 'after' => '2026-03-05'];

        $this->search($query, function (Collection $search): void {
            $this->assertSame(0, $search['count']);
            $this->assertSame(['all-words', 'without-date'], array_column($search['offers'], 'type'));
            $this->assertSame([1, 1], array_column($search['offers'], 'count'));
        });

        $this->search(['search' => 'absent'], function (Collection $search): void {
            $this->assertSame([], $search['offers']);
        });
    }

    public function test_the_queries_do_not_grow_with_the_rows(): void
    {
        $user = $this->actor();
        $chat = $this->openInbox('Paint', $user);

        $this->say($chat, 'Cobalt one.');

        $one = $this->queriesOn('messages', fn () => $this->resolved(['search' => 'cobalt']));

        $this->fillInbox($this->openInbox('Stock', $user)->id, $user, 30);

        $many = $this->queriesOn('messages', fn () => $this->resolved(['search' => 'message']));

        $this->assertSame($one, $many);
    }

    /**
     * Reloads the search box with the request's words and filters, and checks what it shows.
     *
     * @param  array<string, string|int>  $query
     * @param  Closure(Collection<string, mixed>): void  $check
     */
    private function search(array $query, Closure $check): void
    {
        $url = '/tasks?'.http_build_query($query);

        $this->get($url)->assertInertia(fn (AssertableInertia $page) => $page
            ->reloadOnly('spotlightSearch', fn (AssertableInertia $reload) => $reload
                ->where('spotlightSearch', static function (Collection $search) use ($check): bool {
                    $check($search);

                    return true;
                })));
    }

    /**
     * The search box shows these messages, in this order.
     *
     * @param  array<string, string>  $query
     * @param  list<string>  $messageIds
     */
    private function assertRows(array $query, array $messageIds): void
    {
        $this->search($query, function (Collection $search) use ($messageIds, $query): void {
            $found = array_map(
                static fn (string $key): string => last(explode(':', $key)),
                array_column($search['found'], 'key'),
            );

            $this->assertSame($messageIds, $found, http_build_query($query));
        });
    }

    /**
     * The result of the resolver for the request.
     *
     * @param  array<string, string>  $query
     */
    private function resolved(array $query): void
    {
        $this->search($query, static function (): void {});
    }

    private function say(InboxResource $chat, string $body): string
    {
        return $this->dispatch(new CreateMessageCommand($chat->id, CreateMessageData::new($body)))->id;
    }

    private function sayAs(Actor $writer, InboxResource $chat, string $body): string
    {
        $user = $this->current()->actor();

        $this->actAs($writer);

        $messageId = $this->say($chat, $body);

        $this->actAs($user);

        return $messageId;
    }

    private function actAs(Actor $actor): void
    {
        $this->current()->actAs($actor);

        if ($actor instanceof User) {
            $this->actingAs($actor);
        }
    }

    private function newAgent(): Actor
    {
        $values = CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada');
        $agent = $this->dispatch(new CreateAgentCommand($this->accountId(), $values));

        return $this->app->make(ActorResolver::class)->actorOf($agent->actorId);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [TestExtensionDomain::class];
    }
}
