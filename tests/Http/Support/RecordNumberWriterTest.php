<?php

declare(strict_types=1);

namespace Tests\Http\Support;

use App\Engine\Options\Some;
use App\Engine\Search\Dto\SearchQuery;
use App\Engine\Search\Search;
use App\Http\Support\RecordNumberWriter;
use Domain\Chat\Http\CommandCard;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\MovesCommandsToBackground;

#[TestSubject(RecordNumberWriter::class)]
final class RecordNumberWriterTest extends EngineTestCase
{
    use MovesCommandsToBackground;
    use SeedsAccounts;
    use SeedsInbox;

    public function test_a_background_process_is_linked_and_found_by_its_number(): void
    {
        $actor = $this->actor();
        $chat = $this->openInbox('Atlas', [$actor]);
        $run = $this->workInRun($actor, $chat->id);
        $process = $this->moveCommandToBackground($run->id, 'npm test');
        $number = $process->number->get();
        $address = CommandCard::addressOf($chat->id, $process->id);
        $label = __('core.process.number', ['number' => $number]);
        $reference = "process:{$process->id}";
        $writer = $this->app->make(RecordNumberWriter::class);

        $this->assertSame("[{$label}]({$address})", $writer->textOf($reference));
        $this->assertSame("[{$label}]({$address})", $writer->textOf("command:{$process->id}"));

        $query = new SearchQuery("process {$number}", 10, type: new Some('process'), viewer: new Some($actor));
        $hits = $this->app->make(Search::class)->find($query);

        $this->assertCount(1, $hits);
        $this->assertSame($reference, $hits[0]->record->toText());
        $this->assertSame($address, $hits[0]->address);
    }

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

    public function test_a_chat_the_reader_may_not_see_stays_as_written(): void
    {
        $chat = $this->openInbox('Atlas', [$this->actor()]);
        $text = "I started inbox:{$chat->id}.";

        $this->actor();
        $this->current()->actAs($this->agentActor());

        $this->assertSame($text, $this->app->make(RecordNumberWriter::class)->textOf($text));
    }

    public function test_a_chat_shows_as_a_link_to_it(): void
    {
        $chat = $this->openInbox('Atlas', [$this->actor()]);
        $shown = '[the chat]('.route('chats.show', $chat->id).')';

        $text = $this->app->make(RecordNumberWriter::class)->textOf("I started inbox:{$chat->id}.");

        $this->assertSame("I started {$shown}.", $text);
    }
}
