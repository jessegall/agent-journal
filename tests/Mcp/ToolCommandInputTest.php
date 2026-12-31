<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\Exceptions\RecordOfAnotherType;
use App\Mcp\ToolCommandInput;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Illuminate\Support\Str;
use Laravel\Mcp\Request;
use Tests\Mcp\Fixtures\ParcelData;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ToolCommandInput::class)]
final class ToolCommandInputTest extends EngineTestCase
{
    public function test_the_ids_in_a_data_are_read_without_their_type(): void
    {
        $task = (string) Str::ulid();
        $project = (string) Str::ulid();

        $data = $this->inputOf([
            'task' => "task:{$task}",
            'projectId' => "project:{$project}",
            'title' => "task:{$task}",
        ])->dataOf(ParcelData::class);

        $this->assertSame($task, $data->task);
        $this->assertSame($project, $data->projectId);
        $this->assertSame("task:{$task}", $data->title);
    }

    public function test_a_name_stays_as_it_was_sent(): void
    {
        $data = $this->inputOf([
            'task' => 'Paint: the fence',
            'projectId' => (string) Str::ulid(),
            'title' => 'Fence',
        ])->dataOf(ParcelData::class);

        $this->assertSame('Paint: the fence', $data->task);
    }

    public function test_an_id_of_another_type_is_refused(): void
    {
        $input = $this->inputOf([
            'task' => 'project:'.Str::ulid(),
            'projectId' => (string) Str::ulid(),
            'title' => 'Fence',
        ]);

        $this->expectException(RecordOfAnotherType::class);

        $input->dataOf(ParcelData::class);
    }

    public function test_a_kept_call_holds_the_ids_of_a_data_without_their_type(): void
    {
        $project = (string) Str::ulid();

        $arguments = $this->inputOf([
            'title' => 'Fence',
            'project' => "project:{$project}",
        ])->resolvedArguments(CreateTaskCommand::class);

        $this->assertSame($project, $arguments['project']);
    }

    /**
     * What a tool would read from these arguments.
     *
     * @param  array<string, mixed>  $arguments
     * @return ToolCommandInput
     */
    private function inputOf(array $arguments): ToolCommandInput
    {
        return new ToolCommandInput(new Request($arguments), $this->app->make(RecordTypeRegistry::class));
    }
}
