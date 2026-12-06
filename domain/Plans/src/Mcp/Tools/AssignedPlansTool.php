<?php

declare(strict_types=1);

namespace Domain\Plans\Mcp\Tools;

use App\Mcp\Contracts\NumberedPageReader as NumberedPageReaderContract;
use App\Mcp\Data\ToolResult;
use App\Mcp\Support\ListedPage;
use App\Mcp\Support\ToolArgumentSet;
use App\Mcp\Tools\JournalReadTool;
use App\Support\NumberedPage;
use Domain\Plans\Contracts\PlanRepository;
use Domain\Plans\Data\PlanCardData;
use Domain\Plans\Dtos\AssignedPlanSelection;
use Domain\Plans\Enums\PlanStatus;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

/**
 * plans_assigned: one numbered page of the plans the caller holds, with Plans' own state and progress.
 */
#[IsReadOnly]
#[Name('plans_assigned')]
#[Description('The plans you hold, with their state, progress and the assignment reference. Filter by search and states, page through with page and per_page (1 to 100, 20 unless given), or send only the continuation a result gave.')]
final class AssignedPlansTool extends JournalReadTool
{
    public function __construct(
        private readonly PlanRepository $plans,
        private readonly NumberedPageReaderContract $pages,
    ) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'search' => $schema->string()->max(240),
            'states' => $schema->array()->items($this->caseArgument($schema, PlanStatus::class)),
            'page' => $schema->integer()->min(1),
            'per_page' => $this->wholeNumberArgument($schema, NumberedPage::LARGEST_SIZE),
            'continuation' => $schema->string(),
        ];
    }

    protected function read(ToolArgumentSet $arguments): ToolResult
    {
        return $this->pages->reply(
            $this->name(),
            $arguments,
            fn (ToolArgumentSet $initialArguments) => [
                'search' => $initialArguments->optionalString('search'),
                'states' => $initialArguments->stateValues(PlanStatus::class),
                'page' => $initialArguments->positiveIntegerOr('page', 1),
                'per_page' => $initialArguments->positiveIntegerOr('per_page', 20, NumberedPage::LARGEST_SIZE),
            ],
            fn (ToolArgumentSet $filters) => $this->page(self::filtersOf($filters)),
        );
    }

    private static function filtersOf(ToolArgumentSet $filters): AssignedPlanSelection
    {
        $search = $filters->optionalString('search');
        $states = array_map(PlanStatus::from(...), $filters->list('states'));
        $page = new NumberedPage($filters->positiveInteger('page'), $filters->positiveInteger('per_page'));

        return new AssignedPlanSelection(search: $search, states: $states, page: $page);
    }

    private function page(AssignedPlanSelection $filters): ListedPage
    {
        $assignedPlanPage = $this->plans->assignedToCaller($filters);
        $cards = [];

        foreach ($assignedPlanPage->cards as $card) {
            $cards[$card->id] = PlanCardData::fromPlanCard($card)->toArray();
        }

        return new ListedPage(
            $cards,
            $assignedPlanPage->page->number,
            $assignedPlanPage->page->size,
            $assignedPlanPage->total,
        );
    }
}
