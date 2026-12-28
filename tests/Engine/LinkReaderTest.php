<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use App\Engine\Records\LinkReader;
use App\Engine\Records\RecordReference;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Tasks\Models\Task;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(LinkReader::class)]
final class LinkReaderTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsInbox;

    private const string TASK_ID = '01JAAAAAAAAAAAAAAAAAAAAAAA';

    private const string DIFFERENT_TASK_ID = '01JCCCCCCCCCCCCCCCCCCCCCCC';

    private const string PLAN = 'plan:01JBBBBBBBBBBBBBBBBBBBBBBB';

    public function test_a_record_is_about_what_its_links_go_to_and_not_about_what_goes_to_it(): void
    {
        $this->actor();

        $document = new RecordReference('document', '01JDDDDDDDDDDDDDDDDDDDDDDD');
        $task = new RecordReference('task', self::TASK_ID);

        $this->dispatch(new CreateLinkCommand($task->toText(), self::PLAN));
        $this->dispatch(new CreateLinkCommand($document->toText(), $task->toText()));

        $reader = $this->app->make(LinkReader::class);

        $subjects = array_map(
            static fn (RecordReference $subject): string => $subject->toText(),
            $reader->subjectsOf($task),
        );

        $this->assertSame([self::PLAN], $subjects);
        $this->assertSame([], $reader->subjectsOf(new RecordReference('task', self::DIFFERENT_TASK_ID)));
    }

    public function test_the_records_of_one_class_linked_to_a_record_are_found_at_either_end(): void
    {
        $members = [$this->actor()];

        $chats = [
            $this->openInbox('First', $members)->id,
            $this->openInbox('Second', $members)->id,
        ];

        $task = new RecordReference('task', self::TASK_ID);
        $chat = RecordReference::to(Inbox::class, $chats[0]);
        $reader = $this->app->make(LinkReader::class);

        $this->dispatch(new CreateLinkCommand($task->toText(), self::PLAN));
        $this->dispatch(new CreateLinkCommand($task->toText(), "switched-off:{$chats[0]}"));

        $isLinkedBefore = $reader->isLinked($task, $chat);

        $this->dispatch(new CreateLinkCommand($task->toText(), $chat->toText()));
        $this->dispatch(new CreateLinkCommand(RecordReference::to(Inbox::class, $chats[1])->toText(), $task->toText()));

        $this->assertFalse($isLinkedBefore);
        $this->assertTrue($reader->isLinked($task, $chat));
        $this->assertTrue($reader->isLinked($chat, $task));
        $this->assertSame($chats, $reader->idsLinkedTo($task, Inbox::class));
        $this->assertSame([$chats[1]], $reader->newestIdsLinkedTo($task, Inbox::class, 1));
        $this->assertSame(array_reverse($chats), $reader->newestIdsLinkedTo($task, Inbox::class, 5));
        $this->assertSame([$chats[1]], $reader->idsWithSubject($task, Inbox::class));
    }

    public function test_the_records_linked_to_any_of_several_are_found_at_either_end_each_once(): void
    {
        $this->actor();

        $ids = [self::TASK_ID, self::DIFFERENT_TASK_ID];
        $first = '01JEEEEEEEEEEEEEEEEEEEEEEE';
        $second = '01JFFFFFFFFFFFFFFFFFFFFFFF';

        foreach ($ids as $id) {
            $this->dispatch(new CreateLinkCommand("task:{$id}", "inbox:{$first}"));
        }

        $this->dispatch(new CreateLinkCommand("inbox:{$second}", 'task:'.self::TASK_ID));
        $this->dispatch(new CreateLinkCommand('task:'.self::TASK_ID, self::PLAN));

        $reader = $this->app->make(LinkReader::class);

        $this->assertEqualsCanonicalizing([$first, $second], $reader->idsLinkedToAny(Task::class, $ids, Inbox::class));
        $this->assertSame([], $reader->idsLinkedToAny(Task::class, [], Inbox::class));
    }

    public function test_the_links_among_records_are_read_in_one_query_whichever_way_they_go(): void
    {
        $this->actor();

        $task = new RecordReference('task', self::TASK_ID);
        $different = new RecordReference('task', self::DIFFERENT_TASK_ID);
        $plan = RecordReference::fromText(self::PLAN);

        $this->dispatch(new CreateLinkCommand($task->toText(), self::PLAN));

        $reader = $this->app->make(LinkReader::class);
        $linked = [];

        $queries = $this->queriesOn('record_links', static function () use (&$linked, $reader, $task, $different, $plan): void {
            $linked = $reader->linkedAmong([$plan, $different], [$task]);
        });

        $this->assertCount(1, $queries);
        $this->assertSame([$task->toText()], $linked[self::PLAN]);
        $this->assertArrayNotHasKey($different->toText(), $linked);
    }
}
