<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Engine\Help\HelpSearchSource;
use App\Engine\Options\Some;
use App\Engine\Reflection\Reflector;
use App\Engine\Search\Attributes\Searchable;
use App\Engine\Search\Dto\SearchQuery;
use App\Engine\Search\Enums\SearchMatching;
use App\Engine\Search\Exceptions\SearchRefused;
use App\Engine\Search\Search;
use App\Engine\Search\SearchHit;
use App\Mcp\JournalServer;
use App\Mcp\Tools\SearchTool;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Tests\Support\SeedsOutsiders;
use Domain\Core\Inboxes\Commands\CreateUpload\CreateUploadCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Data\CreateUploadData;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\JournalLinks\Tests\Support\SeedsJournalLinks;
use Domain\Notifications\Tests\Support\SeedsNotifications;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Models\Task;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\CountsRowsRead;
use Tests\Support\EngineTestCase;

#[TestSubject(SearchTool::class)]
final class SearchToolTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use CountsRowsRead;
    use SeedsAccounts;
    use SeedsInbox;
    use SeedsJournalLinks;
    use SeedsNotifications;
    use SeedsOutsiders;

    /**
     * More lines than one hit shows.
     */
    private const int MORE_LINES_THAN_SHOWN = 41;

    public function test_a_line_and_a_file_name_from_outside_are_given_without_their_words(): void
    {
        $agent = $this->agentActor();
        $user = $this->actor();
        $link = $this->hostLink($user);
        $inboxId = $link->inbox_id->get();
        $tobias = $this->remoteMember($link, 'Tobias');
        $inboxes = $this->domain(InboxesApi::class);
        $inboxes->addMember($inboxId, $agent->actorId());
        $file = UploadedFile::fake()->createWithContent('socket-outside.txt', 'x');
        $this->asActor($tobias, fn () => $this->dispatch(
            new CreateUploadCommand($inboxId, new CreateUploadData($file)),
        ));
        $this->asActor($tobias, fn () => $inboxes->send($inboxId, 'The socket of Tobias.'));
        $manyLines = implode("\n", array_fill(0, self::MORE_LINES_THAN_SHOWN, 'The socket of the user.'));
        $this->asActor($user, fn () => $inboxes->send($inboxId, $manyLines));

        $this->asActor($agent, function (): void {
            JournalServer::tool(SearchTool::class, ['words' => 'socket'])
                ->assertHasNoErrors()
                ->assertSee('The socket of the user.')
                ->assertDontSee('The socket of Tobias.')
                ->assertDontSee('socket-outside.txt');
        });
    }

    public function test_a_full_list_of_records_asks_nothing_beside_them(): void
    {
        $this->actor();

        $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Fix the zebrafinch', brief: '')));

        $search = $this->app->make(Search::class);
        $full = $this->queriesOn('metrics', fn () => $search->findEverywhere(new SearchQuery('zebrafinch', 1)));
        $room = $this->queriesOn('metrics', fn () => $search->findEverywhere(new SearchQuery('zebrafinch', 2)));

        $this->assertSame([], $full);
        $this->assertCount(1, $room);
    }

    public function test_the_help_gives_no_more_pages_than_the_search_has_room_for(): void
    {
        $help = $this->app->make(HelpSearchSource::class);

        $this->assertCount(1, $help->find(new SearchQuery('the', 1)));
        $this->assertCount(2, $help->find(new SearchQuery('the', 2)));
    }

    public function test_the_hits_name_their_records(): void
    {
        $this->actor();

        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket', brief: '')));

        JournalServer::tool(SearchTool::class, ['words' => 'socket'])
            ->assertHasNoErrors()
            ->assertSee("task:{$task->id}");
    }

    public function test_a_message_from_outside_this_journal_says_so(): void
    {
        $user = $this->actor();
        $outsider = $this->outsider($user->name());
        $inbox = $this->sharedInbox($outsider, $user);

        $this->asActor($outsider, fn () => $this->domain(InboxesApi::class)->send($inbox->id, 'Publish the fence'));

        JournalServer::tool(SearchTool::class, ['words' => 'Publish the fence'])
            ->assertHasNoErrors()
            ->assertSee('"outside":');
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

    public function test_all_finds_each_word_anywhere_in_one_text_and_any_puts_the_most_words_first(): void
    {
        $actor = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $this->openInbox('Talk', [$actor]);

        $inboxes->send($inbox->id, 'We should not ever rely on Git to calculate the diff.');
        $inboxes->send($inbox->id, 'Git is fine for branches.');
        $inboxes->send($inbox->id, 'Lunch.');

        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Calculate totals', brief: 'By hand.')));

        JournalServer::tool(SearchTool::class, ['words' => 'diff git', 'match' => 'all'])
            ->assertHasNoErrors()
            ->assertSee(['"messages":1', 'rely on Git to calculate the diff'])
            ->assertDontSee(['branches', "task:{$task->id}"]);

        $hits = $this->app->make(Search::class)->find(
            new SearchQuery('git calculate diff', 20, matching: SearchMatching::Any),
        );

        $this->assertSame(
            ["inbox:{$inbox->id}", "task:{$task->id}"],
            array_map(static fn (SearchHit $hit): string => $hit->record->toText(), $hits),
        );

        $this->assertStringContainsString('calculate the diff', $hits[0]->matches[0]->line);

        JournalServer::tool(SearchTool::class, ['words' => 'on to', 'match' => 'any'])
            ->assertHasErrors([SearchRefused::wordsTooShort('on to')->getMessage()]);
    }

    public function test_from_keeps_what_one_writer_or_every_user_wrote(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $this->openInbox('Socket', [$user, $agent]);

        $inboxes->send($inbox->id, 'The socket of the user.');

        $this->asActor($agent, fn () => $inboxes->send($inbox->id, 'The socket of the agent.'));

        JournalServer::tool(SearchTool::class, ['words' => 'socket', 'from' => 'user'])
            ->assertHasNoErrors()
            ->assertSee(['"messages":1', 'socket of the user'])
            ->assertDontSee(['socket of the agent', '"attribute":"label"']);

        JournalServer::tool(SearchTool::class, ['words' => 'socket', 'from' => $agent->actorId()])
            ->assertSee(['"messages":1', 'socket of the agent'])
            ->assertDontSee('socket of the user');

        JournalServer::tool(SearchTool::class, ['words' => 'socket'])
            ->assertSee(['"messages":2', '"attribute":"label"']);
    }

    public function test_after_and_before_keep_the_period_with_the_days_themselves(): void
    {
        $actor = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $this->openInbox('Talk', [$actor]);

        foreach (['2026-03-01 09:00' => 'first', '2026-03-02 23:00' => 'second', '2026-03-04 09:00' => 'third'] as $at => $name) {
            $this->travelTo($at);

            $inboxes->send($inbox->id, "Socket {$name}.");
        }

        JournalServer::tool(SearchTool::class, ['words' => 'socket', 'after' => '2026-03-02', 'before' => '2026-03-02'])
            ->assertHasNoErrors()
            ->assertSee(['"messages":1', 'Socket second.'])
            ->assertDontSee(['Socket first.', 'Socket third.']);

        JournalServer::tool(SearchTool::class, ['words' => 'socket', 'after' => '2026-03-02T23:30:00+00:00'])
            ->assertSee('Socket third.')
            ->assertDontSee('Socket second.');

        JournalServer::tool(SearchTool::class, ['words' => 'socket', 'after' => 'yesterday'])
            ->assertHasErrors([SearchRefused::unreadableMoment('yesterday')->getMessage()]);
    }

    #[WritesRecords('a reader in many chats with more messages than a test has time to send')]
    public function test_all_and_any_read_only_what_holds_the_words_for_a_reader_in_many_chats(): void
    {
        $actor = $this->actor();
        $inbox = $this->openInbox('Talk', [$actor]);

        $this->domain(InboxesApi::class)->send($inbox->id, 'Plain words.');

        $this->copy('inboxes', 500, "'id', lpad(n::text, 26, '0'), 'number', 1000 + n");
        $this->copy('inbox_members', 500, "'id', lpad(n::text, 26, '0'), 'inbox_id', lpad(n::text, 26, '0')");

        $this->copy('messages', 10, <<<'SQL'
            'id', lpad(n::text, 13, '0') || right(inboxes.id, 13), 'inbox_id', inboxes.id, 'number', 1000 + n,
            'send_key', null
            SQL, 'inboxes');

        $this->domain(InboxesApi::class)->send($inbox->id, 'Quartz and basalt.');

        DB::select("select gin_clean_pending_list('messages_body_words_index'::regclass)");

        foreach (['inboxes', 'inbox_members', 'messages'] as $table) {
            DB::statement("analyze {$table}");
        }

        foreach (['all', 'any'] as $match) {
            $read = [];

            DB::listen(static function (QueryExecuted $query) use (&$read): void {
                if (str_contains($query->sql, 'ilike')) {
                    $read[] = [$query->sql, $query->bindings];
                }
            });

            JournalServer::tool(SearchTool::class, ['words' => 'quartz basalt', 'match' => $match])
                ->assertSee('Quartz and basalt.');

            $this->assertNotEmpty($read);

            foreach ($read as [$sql, $bindings]) {
                if (str_contains($sql, '"messages"')) {
                    // One message holds the words; the reader's 500 chats are read at most twice.
                    $this->assertLessThan(1_100, $this->rowsReadBy($sql, $bindings), $sql);
                }
            }

            DB::getEventDispatcher()->forget(QueryExecuted::class);
        }
    }

    /**
     * Adds that many copies of one row of the table, once for each row of the other table when one is named.
     */
    private function copy(string $table, int $copies, string $values, string $each = 'generate_series(0, 0)'): void
    {
        DB::statement(<<<SQL
            insert into {$table}
            select copy.* from (select * from {$table} limit 1) as original, {$each}, generate_series(1, {$copies}) as n,
                jsonb_populate_record(null::{$table}, to_jsonb(original) || jsonb_build_object({$values})) as copy
            SQL);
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
