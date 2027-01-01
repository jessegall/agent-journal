<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Domains\ModelQuery;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Engine\Search\Dto\SearchQuery;
use App\Engine\Search\ModelSearch;
use App\Engine\Search\Search;
use App\Engine\Search\SearchHit;
use App\Engine\Shell\Commands\CreateJournalProcess\CreateJournalProcessCommand;
use App\Engine\Shell\Data\CreateJournalProcessData;
use App\Engine\Shell\Models\Process;
use Carbon\CarbonImmutable;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Models\Comment;
use Domain\Core\Inboxes\Commands\CreateInbox\CreateInboxCommand;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Instructions\Commands\CreateUserInstruction\CreateUserInstructionCommand;
use Domain\Instructions\Data\CreateUserInstructionData;
use Domain\Memory\Commands\CreateMemory\CreateMemoryCommand;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Memory\Models\Memory;
use Domain\Tags\Commands\TagRecords\TagRecordsCommand;
use Domain\Tags\Data\TagRecordsData;
use Domain\Tags\Models\Tag;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Contracts\TasksApi;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Models\Task;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsRowsRead;
use Tests\Support\EngineTestCase;

#[TestSubject(Search::class)]
final class SearchTest extends EngineTestCase
{
    use CountsRowsRead;

    public function test_task_search_has_trigram_indexes_for_its_text_and_logs(): void
    {
        $tasks = array_column(Schema::getIndexes('tasks'), 'type', 'name');
        $logs = array_column(Schema::getIndexes('task_logs'), 'type', 'name');

        $this->assertSame('gin', $tasks['tasks_title_words_index']);
        $this->assertSame('gin', $tasks['tasks_brief_words_index']);
        $this->assertSame('gin', $tasks['tasks_outcome_words_index']);
        $this->assertSame('gin', $logs['task_logs_text_words_index']);
    }

    public function test_words_are_found_across_domains(): void
    {
        $actor = $this->actor();

        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket', brief: '')));

        $values = CreateUserInstructionData::new('Close them', 'Close every socket you open.');
        $instruction = $this->dispatch(new CreateUserInstructionCommand($values));

        $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Write the docs', brief: '')));

        $hits = $this->app->make(Search::class)->find(new SearchQuery('SOCKET', 20));
        $records = array_map(static fn ($hit) => $hit->record->toText(), $hits);

        $this->assertEqualsCanonicalizing(["task:{$task->id}", "instruction:{$instruction->id}"], $records);
    }

    public function test_blank_words_find_nothing_and_the_limit_holds(): void
    {
        $actor = $this->actor();
        $tasks = $this->domain(TasksApi::class);

        $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Socket one', brief: '')));
        $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Socket two', brief: '')));

        $search = $this->app->make(Search::class);

        $this->assertSame([], $search->find(new SearchQuery('   ', 20)));
        $this->assertCount(1, $search->find(new SearchQuery('socket', 1)));
    }

    public function test_a_record_says_itself_how_it_shows(): void
    {
        $this->actor();

        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket', brief: '')));
        $record = Task::query()->findOrFail($task->id);

        $search = $this->app->make(ModelSearch::class, [
            'model' => Task::class,
            'attributes' => ['title'],
        ]);

        [$hit] = $search->find(new SearchQuery('socket', 5));

        $this->assertEquals($record->searchHit()->title, $hit->title);
        $this->assertTrue($hit->isNamed);
    }

    public function test_a_tag_by_that_name_stands_before_the_records_that_hold_the_word(): void
    {
        $this->actor();

        $tasks = [];

        foreach (range(1, 3) as $number) {
            $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: "Stock {$number}", brief: '')));

            $tasks[] = "task:{$task->id}";
        }

        $this->dispatch(new TagRecordsCommand(TagRecordsData::new([$tasks[0]], ['stock'])));

        $tag = Tag::query()->named('stock')->sole();
        $hits = $this->app->make(Search::class)->find(new SearchQuery('stock', 3));

        $this->assertSame("tag:{$tag->id}", $hits[0]->record->toText());
        $this->assertCount(3, $hits);
    }

    public function test_each_sort_of_record_gets_its_turn_and_processes_come_last(): void
    {
        $actorId = $this->actor()->actorId();

        foreach (range(1, 3) as $number) {
            $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: "Socket {$number}", brief: '')));

            $work = RecordReference::to(Process::class, "work-{$number}");
            $data = CreateJournalProcessData::new($work, $actorId, "Socket {$number}", 'npm run socket');

            $this->dispatch(new CreateJournalProcessCommand($data));
        }

        $values = CreateUserInstructionData::new('Socket rules', 'Close it.');

        $this->dispatch(new CreateUserInstructionCommand($values));

        $hits = $this->app->make(Search::class)->find(new SearchQuery('socket', 5));
        $types = array_map(static fn (SearchHit $hit): string => $hit->record->type, $hits);

        $this->assertEqualsCanonicalizing(['task', 'instruction'], array_slice($types, 0, 2));
        $this->assertSame(['task', 'task', 'process'], array_slice($types, 2));
    }

    public function test_named_processes_stay_after_documents_and_chats_found_in_their_text(): void
    {
        $actor = $this->actor();

        $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Cobalt task', brief: '')));

        $this->dispatch(new CreateDocumentCommand(
            CreateDocumentData::new(title: 'Notes', abstract: 'Cobalt details.', body: 'More details.'),
        ));

        $inbox = $this->dispatch(new CreateInboxCommand(CreateInboxData::new('Team'), [$actor->actorId()]));

        $this->dispatch(new CreateMessageCommand($inbox->id, CreateMessageData::new('Cobalt update.')));

        $work = RecordReference::to(Process::class, 'cobalt-work');
        $process = CreateJournalProcessData::new($work, $actor->actorId(), 'Cobalt process', 'Run the task');

        $this->dispatch(new CreateJournalProcessCommand($process));

        $hits = $this->app->make(Search::class)->find(new SearchQuery('Cobalt', 4));
        $types = array_map(static fn (SearchHit $hit): string => $hit->record->type, $hits);

        $this->assertEqualsCanonicalizing(['task', 'document', 'inbox'], array_slice($types, 0, 3));
        $this->assertSame('process', $types[3]);
    }

    public function test_a_period_holds_for_each_sort_of_record_also_for_a_process(): void
    {
        $actor = $this->actor();

        $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Cobalt task', brief: '')));

        $this->dispatch(new CreateDocumentCommand(
            CreateDocumentData::new(title: 'Notes', abstract: 'Cobalt details.', body: 'More details.'),
        ));

        $inbox = $this->dispatch(new CreateInboxCommand(CreateInboxData::new('Team'), [$actor->actorId()]));

        $this->dispatch(new CreateMessageCommand($inbox->id, CreateMessageData::new('Cobalt update.')));

        $work = RecordReference::to(Process::class, 'cobalt-work');
        $process = CreateJournalProcessData::new($work, $actor->actorId(), 'Cobalt process', 'Run the task');

        $this->dispatch(new CreateJournalProcessCommand($process));

        $yesterday = new Some(CarbonImmutable::now()->subDay());
        $search = $this->app->make(Search::class);
        $since = $search->find(new SearchQuery('Cobalt', 10, after: $yesterday));
        $types = array_map(static fn (SearchHit $hit): string => $hit->record->type, $since);

        $this->assertEqualsCanonicalizing(['task', 'document', 'inbox', 'process'], $types);
        $this->assertSame([], $search->find(new SearchQuery('Cobalt', 10, before: $yesterday)));
    }

    public function test_the_words_in_messages_and_tasks_are_found_by_an_index_and_not_by_reading_every_text(): void
    {
        // The tables of a test are so small that the database would rather read them whole.
        DB::statement('set local enable_seqscan = off');

        $messages = Message::queryUnder(Inbox::query())
            ->whereLike('body', '%https://example.com/a\_page%', caseSensitive: true);

        $tasks = Task::query()->holdingWordsIn(['title', 'brief', 'outcome', 'logs.text'], 'finding files');

        $planOf = static fn (ModelQuery $query): string => $query->explain()->pluck('QUERY PLAN')->implode("\n");

        $this->assertStringContainsString('messages_body_words_index', $planOf($messages));
        $this->assertStringContainsString('task_logs_text_words_index', $planOf($tasks));
    }

    #[WritesRecords('more tasks and chats than the test has time to make')]
    public function test_words_in_tasks_and_chats_are_found_without_reading_the_ones_that_do_not_hold_them(): void
    {
        $actorId = $this->actor()->actorId();

        $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Quartz', brief: '')));
        $this->dispatch(new CreateInboxCommand(CreateInboxData::new('Quartz'), [$actorId]));

        $this->addCopies('tasks', ['title' => 'Plain', 'number' => true]);
        $this->addCopies('inboxes', ['label' => 'Plain', 'number' => true]);

        $tasks = Task::query()->holdingWordsIn(['title', 'brief', 'outcome', 'logs.text'], 'quartz')->toBase();
        $chats = Inbox::query()->holdingWordsIn(['label', 'messages.body', 'uploads.name'], 'quartz')->toBase();

        // The one that holds the words, found in an index and then fetched by its id.
        $this->assertLessThanOrEqual(2, $this->rowsReadBy($tasks->toSql(), $tasks->getBindings()));
        $this->assertLessThanOrEqual(2, $this->rowsReadBy($chats->toSql(), $chats->getBindings()));
    }

    #[WritesRecords('more memories, comments and processes than the test has time to make')]
    public function test_words_in_memories_comments_and_processes_are_found_without_reading_the_others(): void
    {
        $actorId = $this->actor()->actorId();
        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Work', brief: '')));

        $this->dispatch(new CreateMemoryCommand(CreateMemoryData::new(text: 'Quartz', weight: 5)));
        $this->dispatch(new CreateCommentCommand(CreateCommentData::new('Quartz', "task:{$task->id}")));

        $work = RecordReference::to(Process::class, 'quartz-work');

        $this->dispatch(new CreateJournalProcessCommand(
            CreateJournalProcessData::new($work, $actorId, 'Quartz', 'Run it'),
        ));

        $this->addCopies('memories', ['text' => 'Plain', 'number' => true]);
        $this->addCopies('comments', ['text' => 'Plain', 'number' => true]);
        $this->addCopies('processes', ['name' => 'Plain', 'command' => 'Plain', 'journal_work' => null, 'number' => true]);

        $finds = [
            Memory::query()->holdingWordsIn(['text'], 'quartz'),
            Comment::query()->holdingWordsIn(['text'], 'quartz'),
            Process::query()->holdingWordsIn(['name', 'command'], 'quartz'),
        ];

        foreach ($finds as $find) {
            $query = $find->toBase();

            // Fetched once by the index and once more by its id.
            $this->assertLessThanOrEqual(2, $this->rowsReadBy($query->toSql(), $query->getBindings()));
        }
    }

    /**
     * Adds five thousand copies of the only row of the table, with these values; a true one is a number of its own.
     *
     * @param  string  $table
     * @param  array<string, mixed>  $changes
     */
    private function addCopies(string $table, array $changes): void
    {
        $values = ["'id', lpad(n::text, 26, '0')"];

        foreach ($changes as $column => $value) {
            $written = match ($value) {
                true => '1000000 + n',
                null => 'null',
                default => "'{$value}'",
            };

            $values[] = "'{$column}', {$written}";
        }

        $copied = implode(', ', $values);

        DB::statement(<<<SQL
            insert into {$table}
            select copy.* from {$table}, generate_series(1, 5000) as n,
                jsonb_populate_record({$table}, jsonb_build_object({$copied})) as copy
            SQL);

        // New entries of an index of words wait in a list until the database cleans up, which a test never does.
        DB::select(<<<'SQL'
            select gin_clean_pending_list(pg_index.indexrelid)
            from pg_index
            join pg_class on pg_class.oid = pg_index.indexrelid
            join pg_am on pg_am.oid = pg_class.relam
            where pg_index.indrelid = ?::regclass and pg_am.amname = 'gin'
            SQL, [$table]);

        DB::statement("analyze {$table}");
    }
}
