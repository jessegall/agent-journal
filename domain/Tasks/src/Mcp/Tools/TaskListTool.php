<?php

declare(strict_types=1);

namespace Domain\Tasks\Mcp\Tools;

use App\Mcp\Contracts\NumberedPageReader as NumberedPageReaderContract;
use App\Mcp\Data\ToolResult;
use App\Mcp\Support\ListedPage;
use App\Mcp\Support\ToolArgumentSet;
use App\Mcp\Tools\JournalReadTool;
use App\Support\Assign\AssignmentHolder;
use App\Support\Assign\Data\AssignmentData;
use App\Support\NumberedPage;
use Domain\Tasks\Data\TaskExecutionData;
use Domain\Tasks\Dtos\TaskList;
use Domain\Tasks\Dtos\TaskListSelection;
use Domain\Tasks\Enums\TaskStatus;
use Illuminate\Contracts\JsonSchema\JsonSchema;

/**
 * Reads a page of task cards, with the continuation of a shortened page.
 */
abstract class TaskListTool extends JournalReadTool
{
    /**
     * Takes the pages that turn a task list into numbered pages.
     */
    public function __construct(private readonly NumberedPageReaderContract $pages) {}

    final public function schema(JsonSchema $schema): array
    {
        return [
            'search' => $schema->string()->max(240),
            'states' => $schema->array()->items($this->caseArgument($schema, TaskStatus::class)),
            'page' => $schema->integer()->min(1),
            'per_page' => $this->wholeNumberArgument($schema, NumberedPage::LARGEST_SIZE),
            'continuation' => $schema->string(),
        ];
    }

    final protected function read(ToolArgumentSet $arguments): ToolResult
    {
        return $this->pages->reply(
            $this->name(),
            $arguments,
            fn (ToolArgumentSet $initialArguments) => [
                'search' => $initialArguments->optionalString('search'),
                'states' => $initialArguments->stateValues(TaskStatus::class),
                'page' => $initialArguments->positiveIntegerOr('page', 1),
                'per_page' => $initialArguments->positiveIntegerOr('per_page', 20, NumberedPage::LARGEST_SIZE),
            ],
            fn (ToolArgumentSet $filters) => $this->page(self::filtersOf($filters)),
        );
    }

    private static function filtersOf(ToolArgumentSet $filters): TaskListSelection
    {
        $search = $filters->optionalString('search');
        $states = array_map(TaskStatus::from(...), $filters->list('states'));
        $page = new NumberedPage($filters->positiveInteger('page'), $filters->positiveInteger('per_page'));

        return new TaskListSelection(search: $search, states: $states, page: $page);
    }

    /**
     * The tasks the tool lists for the filters.
     */
    abstract protected function tasks(TaskListSelection $filters): TaskList;

    private function page(TaskListSelection $filters): ListedPage
    {
        $taskPage = $this->tasks($filters);
        $cards = [];

        foreach ($taskPage->cards as $card) {
            $cards[$card->id] = [
                'id' => $card->id,
                'title' => $card->title,
                'state' => $card->status->value,
                'holder' => $card->holder->map(
                    fn (AssignmentHolder $holder) => AssignmentData::ofHolder($holder)->toArray(),
                )->getOrElse(null),
                'execution' => TaskExecutionData::fieldsOf($card->execution),
            ];
        }

        return new ListedPage($cards, $taskPage->page->number, $taskPage->page->size, $taskPage->total);
    }
}
