<?php

declare(strict_types=1);

namespace Domain\Rules\Support\Mcp;

use App\Mcp\Contracts\NumberedPageReader as NumberedPageReaderContract;
use App\Mcp\Data\ToolResult;
use App\Mcp\Support\ListedPage;
use App\Mcp\Support\ToolArgumentSet;
use Domain\Rules\Dtos\RuleListSelection;
use Domain\Rules\Enums\RuleStatus;
use Domain\Rules\Resolvers\RuleResolver;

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
            fn (ToolArgumentSet $filters) => $this->page(self::filtersOf($filters)),
        );
    }

    private static function filtersOf(ToolArgumentSet $filters): RuleListSelection
    {
        $page = $filters->positiveInteger('page');
        $status = $filters->enum('state', RuleStatus::class);

        return new RuleListSelection(page: $page, status: $status);
    }

    private function page(RuleListSelection $filters): ListedPage
    {
        $statuses = self::statusesOf($filters);
        $total = RuleResolver::countListed($filters->search, $statuses)->resolve();
        $page = self::pageWithin($filters, $total);
        $listed = RuleResolver::listedPage($filters->search, $statuses, $page, RuleListSelection::PAGE_SIZE);
        $cards = [];

        foreach ($listed->many()->resolve() as $rule) {
            $resource = $rule->asResource();

            $cards[$resource->id] = [
                'rule_id' => $resource->id,
                'number' => $resource->number,
                'status' => $resource->status->value,
                'preview' => mb_strimwidth($resource->text, 0, 180, '…'),
            ];
        }

        return new ListedPage($cards, $page, RuleListSelection::PAGE_SIZE, $total);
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
     * The page the filters ask for, kept between the first and the last page of this many rules.
     */
    private static function pageWithin(RuleListSelection $filters, int $total): int
    {
        $pageCount = (int) ceil($total / RuleListSelection::PAGE_SIZE);
        $lastPage = max(1, $pageCount);

        return min(max(1, $filters->page), $lastPage);
    }
}
