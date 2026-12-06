<?php

declare(strict_types=1);

namespace Domain\Rules\Support\Mcp;

use App\Mcp\Contracts\NumberedPageReader as NumberedPageReaderContract;
use App\Mcp\Data\ToolResult;
use App\Mcp\Support\ListedPage;
use App\Mcp\Support\ToolArgumentSet;
use Domain\Rules\Contracts\RuleRepository;
use Domain\Rules\Dtos\RuleListSelection;
use Domain\Rules\Enums\RuleStatus;

final readonly class RulesListResult
{
    public const string TOOL = 'rules_list';

    public function __construct(private RuleRepository $rules, private NumberedPageReaderContract $pages) {}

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
        $page = $this->rules->list($filters);
        $cards = [];

        foreach ($page->rules as $rule) {
            $cards[$rule->id] = [
                'rule_id' => $rule->id,
                'number' => $rule->number,
                'status' => $rule->status->value,
                'preview' => mb_strimwidth($rule->text, 0, 180, '…'),
            ];
        }

        return new ListedPage($cards, $page->page, RuleListSelection::PAGE_SIZE, $page->total);
    }
}
