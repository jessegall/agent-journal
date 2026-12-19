<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use App\Engine\Records\LinkReader;
use App\Engine\Records\RecordReference;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Models\Inbox;

#[EngineTest(LinkReader::class)]
final class LinkReaderTest extends EngineTestCase
{
    private const string TASK_ID = '01JAAAAAAAAAAAAAAAAAAAAAAA';

    private const string DIFFERENT_TASK_ID = '01JCCCCCCCCCCCCCCCCCCCCCCC';

    private const string PLAN = 'plan:01JBBBBBBBBBBBBBBBBBBBBBBB';

    public function test_a_record_has_the_links_at_either_end_and_none_of_a_different_record_of_its_type(): void
    {
        $this->actor();

        $this->dispatch(new CreateLinkCommand('task:'.self::TASK_ID, self::PLAN));
        $this->dispatch(new CreateLinkCommand('document:01JDDDDDDDDDDDDDDDDDDDDDDD', 'task:'.self::TASK_ID));

        $reader = $this->app->make(LinkReader::class);

        $this->assertCount(2, $reader->of(new RecordReference('task', self::TASK_ID)));
        $this->assertCount(0, $reader->of(new RecordReference('task', self::DIFFERENT_TASK_ID)));
    }

    public function test_the_records_of_one_class_linked_to_a_record_are_found_at_either_end(): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $members = [$this->actor()];

        $chats = [
            $inboxes->create(label: 'First', members: $members)->id,
            $inboxes->create(label: 'Second', members: $members)->id,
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
    }
}
