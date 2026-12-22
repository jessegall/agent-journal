<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Pages;

use App\Engine\Records\RecordReference;
use Domain\Chat\Enums\RecordCardStatus;
use Domain\Chat\Support\RecordCardRegistry;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\CreateTaskLog\CreateTaskLogCommand;
use Domain\Tasks\Commands\DeleteTask\DeleteTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\CreateTaskLogData;
use Domain\Tasks\Data\TaskCardData;
use Domain\Tasks\Http\TaskCard;
use Domain\Tasks\Models\Task;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(TaskCard::class)]
final class TaskCardTest extends EngineTestCase
{
    public function test_three_tasks_get_their_title_status_and_address_from_two_queries(): void
    {
        $this->actor();

        $references = [$this->reference('Fix the socket'), $this->reference('Notes'), $this->reference('Ship the fix')];

        DB::enableQueryLog();

        $cards = $this->domain(RecordCardRegistry::class)->cardsOf($references);

        $this->assertCount(2, DB::getQueryLog());
        $this->assertCount(3, $cards);

        $card = $cards[$references[1]->toText()];

        $this->assertInstanceOf(TaskCardData::class, $card);
        $this->assertSame('Notes', $card->title);
        $this->assertSame(RecordCardStatus::Open, $card->status);
        $this->assertSame(route('tasks.show', $references[1]->id), $card->href);
    }

    public function test_a_task_shows_its_last_log_line_and_what_it_is_about_until_there_is_one(): void
    {
        $this->actor();

        $reference = $this->reference('Fix the socket');
        $before = $this->cardOf($reference)->line;

        foreach (['Found it.', 'Wrote the **fix**.'] as $text) {
            $this->dispatch(new CreateTaskLogCommand($reference->id, CreateTaskLogData::new(text: $text)));
        }

        $this->assertSame('It matters.', $before);
        $this->assertSame('Wrote the fix.', $this->cardOf($reference)->line);
    }

    public function test_a_deleted_task_has_no_card(): void
    {
        $this->actor();

        $reference = $this->reference('Fix the socket');

        $this->dispatch(new DeleteTaskCommand($reference->id));

        $this->assertSame([], $this->domain(RecordCardRegistry::class)->cardsOf([$reference]));
    }

    /**
     * The card of the task.
     */
    private function cardOf(RecordReference $reference): TaskCardData
    {
        $card = $this->domain(RecordCardRegistry::class)->cardsOf([$reference])[$reference->toText()];

        $this->assertInstanceOf(TaskCardData::class, $card);

        return $card;
    }

    /**
     * @param  string  $title
     * @return RecordReference
     */
    private function reference(string $title): RecordReference
    {
        return RecordReference::to(
            Task::class,
            $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: $title, brief: 'It matters.')))->id,
        );
    }
}
