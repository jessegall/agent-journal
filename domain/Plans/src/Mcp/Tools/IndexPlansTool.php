<?php

declare(strict_types=1);

namespace Domain\Plans\Mcp\Tools;

use App\Mcp\IndexTool;
use Domain\Plans\Http\Filters\PlanListFilter;
use Domain\Plans\Models\Plan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

/**
 * @extends IndexTool<Plan>
 */
#[Description('plans.mcp.tools.index.description')]
final class IndexPlansTool extends IndexTool
{
    protected string $name = 'plans_index';

    #[Override]
    protected function query(Request $request): Builder
    {
        return Plan::query()->newestNumberFirst();
    }

    #[Override]
    protected function itemOf(Model $record): array
    {
        return [
            'plan' => $record->number,
            'title' => $record->title,
            'status' => $record->status->value,
        ];
    }

    #[Override]
    protected function filterType(): string
    {
        return PlanListFilter::class;
    }
}
