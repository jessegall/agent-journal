<?php

declare(strict_types=1);

namespace Domain\Plans\Mcp\Tools;

use App\Engine\Records\Enums\OwnerGroup;
use App\Mcp\IndexTool;
use Domain\Plans\Http\Filters\PlanListFilter;
use Domain\Plans\Models\Plan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * @extends IndexTool<Plan>
 */
#[Name('plans_index')]
#[Description('plans.mcp.tools.index.description')]
final class IndexPlansTool extends IndexTool
{
    /**
     * {@inheritDoc}
     */
    protected bool $namesOwner = true;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function ownerGroups(): array
    {
        return OwnerGroup::WITHOUT_PROJECT;
    }

    #[Override]
    protected function query(Request $request): Builder
    {
        return Plan::query()->newestNumberFirst();
    }

    #[Override]
    protected function itemOf(Model $record): array
    {
        return [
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
