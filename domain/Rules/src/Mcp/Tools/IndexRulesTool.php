<?php

declare(strict_types=1);

namespace Domain\Rules\Mcp\Tools;

use App\Mcp\IndexTool;
use Domain\Rules\Http\Filters\RuleListFilter;
use Domain\Rules\Models\Rule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

/**
 * @extends IndexTool<Rule>
 */
#[Description('rules.mcp.tools.index.description')]
final class IndexRulesTool extends IndexTool
{
    protected string $name = 'rules_index';

    #[Override]
    protected function query(Request $request): Builder
    {
        return Rule::query()->newestNumberFirst();
    }

    #[Override]
    protected function itemOf(Model $record): array
    {
        return [
            'rule' => $record->number,
            'text' => $record->text,
            'status' => $record->status->value,
        ];
    }

    #[Override]
    protected function filterType(): string
    {
        return RuleListFilter::class;
    }
}
