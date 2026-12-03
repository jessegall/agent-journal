<?php

declare(strict_types=1);

namespace Domain\Rules\Support\Mcp;

use App\Mcp\Contracts\NumberedPageReader as NumberedPageReaderContract;
use App\Mcp\Data\ToolResult;
use App\Mcp\Support\ListedPage;
use App\Mcp\Support\ToolArguments;
use Domain\Rules\Contracts\RuleRepository;
use Domain\Rules\Dtos\RuleFilters;
use Domain\Rules\Enums\RuleStatus;

final readonly class RulesListResult
{
    public const string TOOL = 'rules_list';

    public function __construct(private RuleRepository $rules, private NumberedPageReaderContract $pages) {}

    public function read(ToolArguments $arguments): ToolResult
    {
        return $this->pages->reply(
            self::TOOL,
            $arguments,
            fn (ToolArguments $initialArguments) => [
                'state' => $initialArguments->enumOr('state', RuleStatus::Active)->value,
                'page' => $initialArguments->positiveIntegerOr('page', 1),
            ],
            fn (ToolArguments $filters) => $this->page(self::filtersOf($filters)),
        );
    }

    private static function filtersOf(ToolArguments $filters): RuleFilters
    {
        $page = $filters->positiveInteger('page');
        $status = $filters->enum('state', RuleStatus::class);

        return new RuleFilters(page: $page, status: $status);
    }

    private function page(RuleFilters $filters): ListedPage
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

        return new ListedPage($cards, $page->page, RuleRepository::PER_PAGE, $page->total);
    }
}
