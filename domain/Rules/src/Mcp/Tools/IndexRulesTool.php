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
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * @extends IndexTool<Rule>
 */
#[Name('rules_index')]
#[Description('rules.mcp.tools.index.description')]
final class IndexRulesTool extends IndexTool
{
    #[Override]
    protected function query(Request $request): Builder
    {
        return Rule::query()->newestNumberFirst();
    }

    #[Override]
    protected function itemOf(Model $record): array
    {
        return [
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
