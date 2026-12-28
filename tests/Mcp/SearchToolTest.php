<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Engine\Options\Some;
use App\Engine\Reflection\Reflector;
use App\Engine\Search\Attributes\Searchable;
use App\Engine\Search\Dto\SearchQuery;
use App\Engine\Search\Exceptions\SearchRefused;
use App\Engine\Search\Search;
use App\Engine\Search\SearchHit;
use App\Mcp\JournalServer;
use App\Mcp\Tools\SearchTool;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Notifications\Tests\Support\SeedsNotifications;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Models\Task;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(SearchTool::class)]
final class SearchToolTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAccounts;
    use SeedsInbox;
    use SeedsNotifications;

    public function test_the_hits_name_their_records(): void
    {
        $this->actor();

        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket', brief: '')));

        JournalServer::tool(SearchTool::class, ['words' => 'socket'])
            ->assertHasNoErrors()
            ->assertSee("task:{$task->id}");
    }

    public function test_a_search_without_a_hit_says_how_many_records_of_others_hold_the_words(): void
    {
        $data = CreateDocumentData::new(title: 'Rust plan', body: 'The hooks.');

        $this->asActor($this->agentActor(), fn () => $this->dispatch(new CreateDocumentCommand($data)));

        $this->asActor($this->agentActor(), function (): void {
            JournalServer::tool(SearchTool::class, ['words' => 'Rust plan'])
                ->assertHasNoErrors()
                ->assertSee(trans_choice('core.mcp.tools.search.found_elsewhere', 1));

            JournalServer::tool(SearchTool::class, ['words' => 'Rust plan', 'owner' => 'all'])->assertSee('Rust plan');
            JournalServer::tool(SearchTool::class, ['words' => 'Nowhere'])
                ->assertHasNoErrors()
                ->assertDontSee('owner');
        });
    }

    public function test_a_search_counts_the_records_of_others_without_reading_them(): void
    {
        $this->asActor($this->agentActor(), fn () => $this->dispatch(new CreateDocumentCommand(
            CreateDocumentData::new(title: 'Rust plan', body: 'The hooks.'),
        )));

        $queries = $this->queriesOn('documents', function (): void {
            $this->asActor($this->agentActor(), function (): void {
                JournalServer::tool(SearchTool::class, ['words' => 'Rust plan'])
                    ->assertHasNoErrors()
                    ->assertSee(trans_choice('core.mcp.tools.search.found_elsewhere', 1));
            });
        });

        $reads = preg_grep('/^select \* from "documents"/', $queries);

        $this->assertCount(1, $reads);
    }

    public function test_a_named_type_gives_records_of_that_type_only(): void
    {
        $this->actor();

        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket', brief: '')));
        $document = $this->dispatch(new CreateDocumentCommand(CreateDocumentData::new(title: 'Notes', body: 'A socket.')));

        JournalServer::tool(SearchTool::class, [
            'words' => 'socket',
            'type' => 'document',
        ])
            ->assertSee("document:{$document->id}")
            ->assertDontSee("task:{$task->id}");
    }

    public function test_a_named_record_gives_its_lines_that_hold_the_words(): void
    {
        $this->actor();

        $body = "First.\nThe Socket closes.\nLast.";
        $document = $this->dispatch(new CreateDocumentCommand(CreateDocumentData::new(title: 'Notes', body: $body)));

        JournalServer::tool(SearchTool::class, [
            'words' => 'socket',
            'record' => "document:{$document->id}",
        ])
            ->assertSee(['"attribute":"body","lineNumber":2', 'The Socket closes.'])
            ->assertDontSee('First.');
    }

    public function test_a_named_attribute_is_the_only_one_searched(): void
    {
        $this->actor();

        $named = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket', brief: '')));
        $briefed = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Fix it', brief: 'The socket.')));

        JournalServer::tool(SearchTool::class, [
            'words' => 'socket',
            'type' => 'task',
            'attribute' => 'brief',
        ])
            ->assertSee("task:{$briefed->id}")
            ->assertDontSee("task:{$named->id}");

        $count = $this->app->make(Search::class)->countRecords(
            new SearchQuery('socket', 20, new Some('task'), new Some('brief')),
        );

        $this->assertSame(1, $count);
    }

    public function test_the_messages_inside_a_chat_are_searched(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $actor = $this->actor();
        $inbox = $this->openInbox('Talk', [$actor]);
        $other = $this->openInbox('Else', [$actor]);

        $inboxes->send($inbox->id, 'Hello.');
        $inboxes->send($inbox->id, 'The socket drops.');
        $inboxes->send($other->id, 'Another socket.');

        JournalServer::tool(SearchTool::class, [
            'words' => 'socket',
            'record' => "inbox:{$inbox->id}",
        ])
            ->assertSee([
                route('inboxes.show', $inbox->id, absolute: false),
                '"attribute":"messages.body"',
                'The socket drops.',
                '"part":2',
            ])
            ->assertDontSee(['Hello.', 'Another socket.']);
    }

    #[WritesRecords('more messages with one common word than a test has time to send')]
    public function test_a_common_word_finds_its_chats_however_many_messages_hold_it(): void
    {
        $actor = $this->actor();
        $inboxIds = [];

        foreach (range(1, 11) as $chat) {
            $inboxIds[] = $this->openInbox("Talk {$chat}", [$actor])->id;

            $this->domain(InboxesApi::class)->send($inboxIds[$chat - 1], 'The socket drops.');

            $sent = (array) DB::table('messages')->where('inbox_id', $inboxIds[$chat - 1])->first();

            DB::table('messages')->insert(array_map(static fn (int $number): array => [
                ...$sent,
                'id' => strtolower((string) Str::ulid()),
                'number' => $number,
                'send_key' => null,
            ], range(1_001, 1_050)));
        }

        $response = JournalServer::tool(SearchTool::class, [
            'words' => 'socket',
            'type' => 'inbox',
        ]);

        $response->assertHasNoErrors()->assertSee(array_map(
            static fn (string $inboxId): string => route('inboxes.show', $inboxId, absolute: false),
            $inboxIds,
        ));
    }

    public function test_a_chat_says_how_many_messages_hold_the_words_and_who_wrote_each(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $actor = $this->actor();
        $inbox = $this->openInbox('Talk', [$actor]);

        for ($number = 1; $number <= 12; $number++) {
            $last = $inboxes->send($inbox->id, "Socket {$number}.\nThe socket again.");
        }

        $response = JournalServer::tool(SearchTool::class, [
            'words' => 'socket',
            'type' => 'inbox',
        ]);

        $response->assertSee([
            '"messages":12',
            "\"message\":\"{$last->id}\"",
            "\"from\":\"{$actor->name()}\"",
            '"at":',
            'Socket 12.',
            'Socket 1.',
        ]);
    }

    public function test_a_record_named_by_the_words_comes_before_one_that_only_holds_them(): void
    {
        $this->actor();

        $named = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket', brief: '')));
        $holding = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Fix it', brief: 'The socket.')));
        $hits = $this->app->make(Search::class)->find(new SearchQuery('socket', 20));

        $this->assertSame([$named->id, $holding->id], array_map(static fn (SearchHit $hit) => $hit->record->id, $hits));

        $count = $this->app->make(Search::class)->countRecords(new SearchQuery('socket', 1, new Some('task')));

        $this->assertSame(1, $count);
    }

    public function test_what_is_not_searched_is_refused_with_what_is(): void
    {
        $this->actor();

        JournalServer::tool(SearchTool::class, [
            'words' => 'a',
            'type' => 'task',
            'attribute' => 'colour',
        ])
            ->assertHasErrors([
                SearchRefused::unknownAttribute('task', 'colour', Reflector::of(Task::class)->attribute(Searchable::class)->attributes)->getMessage(),
            ]);

        JournalServer::tool(SearchTool::class, [
            'words' => 'a',
            'attribute' => 'title',
        ])
            ->assertHasErrors([SearchRefused::attributeWithoutType('title')->getMessage()]);
    }

    public function test_every_attribute_of_every_type_can_be_searched(): void
    {
        $this->actor();

        $search = $this->app->make(Search::class);

        foreach ($search->attributes() as $type => $attributes) {
            foreach ($attributes as $attribute) {
                $query = new SearchQuery('no such words', 1, new Some($type), new Some($attribute));

                $this->assertSame([], $search->findEverywhere($query));
            }
        }
    }

    public function test_the_notifications_of_others_take_no_place_of_an_visible_one(): void
    {
        $actor = $this->actor();
        $visible = $this->notificationFor($actor->actorId());
        $other = $this->newActor()->actorId();

        foreach (range(1, 20) as $ignored) {
            $hidden = $this->notificationFor($other);
        }

        JournalServer::tool(SearchTool::class, [
            'words' => 'worker',
            'type' => 'notification',
            'limit' => 1,
        ])
            ->assertSee("notification:{$visible->id}")
            ->assertDontSee("notification:{$hidden->id}");
    }
}
