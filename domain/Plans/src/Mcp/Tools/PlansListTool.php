<?php

declare(strict_types=1);

namespace Domain\Plans\Mcp\Tools;

use App\Mcp\Contracts\NumberedPageReader as NumberedPageReaderContract;
use App\Mcp\Data\ToolResult;
use App\Mcp\Support\ListedPage;
use App\Mcp\Support\ToolArgumentSet;
use App\Mcp\Tools\JournalReadTool;
use Domain\Plans\Contracts\PlanRepository;
use Domain\Plans\Data\PlanCardData;
use Domain\Plans\Dtos\PlanListSelection;
use Domain\Plans\Enums\PlanStatus;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

/**
 * plans_list: one page of every plan, 20 to a page as Plans keeps it, with state and progress.
 */
#[IsReadOnly]
#[Name('plans_list')]
#[Description('Every plan, 20 to a page, with state, progress and holder. Filter by search and states and choose the page, or send only the continuation a result gave.')]
final class PlansListTool extends JournalReadTool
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
            ],
            fn (ToolArgumentSet $filters) => $this->page(self::filtersOf($filters)),
        );
    }

    private static function filtersOf(ToolArgumentSet $filters): PlanListSelection
    {
        $search = $filters->optionalString('search');
        $page = $filters->positiveInteger('page');
        $states = array_map(PlanStatus::from(...), $filters->list('states'));

        return new PlanListSelection(search: $search, page: $page, states: $states);
    }

    private function page(PlanListSelection $filters): ListedPage
    {
        $planPage = $this->plans->list($filters);
        $cards = [];

        foreach ($planPage->cards as $card) {
            $cards[$card->id] = PlanCardData::fromPlanCard($card)->toArray();
        }

        return new ListedPage($cards, $planPage->page, $planPage->perPage, $planPage->total);
    }
}
