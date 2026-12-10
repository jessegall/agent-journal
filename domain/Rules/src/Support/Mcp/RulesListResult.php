<?php

declare(strict_types=1);

namespace Domain\Rules\Support\Mcp;

use App\Mcp\Contracts\NumberedPageReader as NumberedPageReaderContract;
use App\Mcp\Data\ToolResult;
use App\Mcp\Support\ListedPage;
use App\Mcp\Support\ToolArgumentSet;
use App\Support\Resolver\RecordPage;
use Domain\Rules\Dtos\RuleListSelection;
use Domain\Rules\Dtos\Support\RuleListQuery;
use Domain\Rules\Enums\RuleStatus;
use Domain\Rules\Http\Resolvers\RuleListPageResolver;
use Domain\Rules\Models\Rule;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * @deprecated
 */
final readonly class RulesListResult
{
    public const string TOOL = 'rules_list';

    public function __construct(private NumberedPageReaderContract $pages) {}

    public function read(ToolArgumentSet $arguments): ToolResult
    {
        return $this->pages->reply(
            self::TOOL,
            $arguments,
            fn (ToolArgumentSet $initialArguments) => [
                'state' => $initialArguments->enumOr('state', RuleStatus::Active)->value,
                'page' => $initialArguments->positiveIntegerOr('page', 1),
            ],
            fn (ToolArgumentSet $filters) => $this->page(RuleListSelection::filtersOf($filters)),
        );
    }

    private function page(RuleListSelection $filters): ListedPage
    {
        $statuses = self::statusesOf($filters);
        $list = new RuleListQuery($filters->search, $statuses);
        $listed = self::listedPage($list, $filters->page);
        $cards = [];

        foreach ($listed->items() as $rule) {
            $resource = $rule->asResource();

            $cards[$resource->id] = [
                'rule_id' => $resource->id,
                'number' => $resource->number,
                'status' => $resource->status->value,
                'preview' => mb_strimwidth($resource->text, 0, 180, '…'),
            ];
        }

        return new ListedPage($cards, $listed->currentPage(), RuleListSelection::PAGE_SIZE, $listed->total());
    }

    /**
     * The statuses the filters name: one, or none for every status.
     *
     * @return list<RuleStatus>
     */
    private static function statusesOf(RuleListSelection $filters): array
    {
        if ($filters->status === null) {
            return [];
        }

        return [$filters->status];
    }

    /**
     * The page of the list the filters ask for, the last page when the number lies past it.
     *
     * @return LengthAwarePaginator<int, Rule>
     */
    private static function listedPage(RuleListQuery $list, int $number): LengthAwarePaginator
    {
        $requestedPage = new RecordPage(max(1, $number), RuleListSelection::PAGE_SIZE);
        $listed = RuleListPageResolver::of($list, $requestedPage)->resolve();

        if ($listed->currentPage() <= $listed->lastPage()) {
            return $listed;
        }

        $last = new RecordPage($listed->lastPage(), RuleListSelection::PAGE_SIZE);

        return RuleListPageResolver::of($list, $last)->resolve();
    }
}
