<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Support;

use Domain\Chat\Support\RecordNumberWriter;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(RecordNumberWriter::class)]
final class RecordNumberWriterTest extends EngineTestCase
{
    public function test_a_record_named_by_its_id_shows_as_its_number_linked_to_its_page(): void
    {
        $this->actor();

        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket', brief: '')));
        $shown = "[task {$task->number}](".route('tasks.show', $task->id).')';
        $writer = $this->app->make(RecordNumberWriter::class);
        $text = "Done with task:{$task->id}, see `task:{$task->id}`.";
        $expected = str_replace(["`task:{$task->id}`", "task:{$task->id}"], $shown, $text);

        $this->assertSame($expected, $writer->textOf($text));
    }

    public function test_a_record_that_is_gone_one_without_a_number_and_code_stay_as_written(): void
    {
        $this->actor();

        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket', brief: '')));

        $text = "task:01jaaaaaaaaaaaaaaaaaaaaaaa, inbox:01jaaaaaaaaaaaaaaaaaaaaaaa\n\n```\nread task:{$task->id}\n```";

        $this->assertSame($text, $this->app->make(RecordNumberWriter::class)->textOf($text));
    }

    public function test_a_chat_shows_as_a_link_to_it(): void
    {
        $chat = $this->domain(InboxesApi::class)->create(label: 'Atlas', members: [$this->actor()]);
        $shown = '[the chat]('.route('chats.show', $chat->id).')';

        $this->assertSame("I started {$shown}.", $this->app->make(RecordNumberWriter::class)->textOf("I started inbox:{$chat->id}."));
    }
}
