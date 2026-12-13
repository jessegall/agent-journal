<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Pages;

use App\Engine\Records\RecordReference;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\Enums\RecordCardStatus;
use App\Http\RecordCards\RecordCardReader;
use Domain\Tasks\Commands\DeleteTask\DeleteTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\TaskCardData;
use Domain\Tasks\Http\TaskCard;
use Domain\Tasks\Models\Task;
use Domain\Tasks\TasksApi;
use Illuminate\Support\Facades\DB;

#[Tests(TaskCard::class)]
final class TaskCardTest extends EngineTestCase
{
    public function test_three_tasks_get_their_title_status_and_address_from_one_query(): void
    {
        $this->actor();

        $references = [
            $this->reference('Fix the socket'),
            $this->reference('Notes'),
            $this->reference('Ship the fix'),
        ];

        DB::enableQueryLog();

        $cards = $this->domain(RecordCardReader::class)->cardsOf($references);

        $this->assertCount(1, DB::getQueryLog());
        $this->assertCount(3, $cards);

        $card = $cards[$references[1]->toText()];

        $this->assertInstanceOf(TaskCardData::class, $card);
        $this->assertSame('Notes', $card->title);
        $this->assertSame(RecordCardStatus::Open, $card->status);
        $this->assertSame(route('tasks.show', $references[1]->id), $card->href);
    }

    public function test_a_deleted_task_has_no_card(): void
    {
        $this->actor();

        $reference = $this->reference('Fix the socket');

        $this->dispatch(new DeleteTaskCommand($reference->id));

        $this->assertSame([], $this->domain(RecordCardReader::class)->cardsOf([$reference]));
    }

    private function reference(string $title): RecordReference
    {
        $data = CreateTaskData::from(['title' => $title, 'brief' => 'It matters.']);

        return RecordReference::to(Task::class, $this->domain(TasksApi::class)->create($data)->id);
    }
}
