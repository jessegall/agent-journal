<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Mcp\Tools;

use App\Mcp\IndexTool;
use Domain\Core\Agents\Http\Filters\AgentListFilter;
use Domain\Core\Agents\Models\Agent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

/**
 * @extends IndexTool<Agent>
 */
#[Description('agents.mcp.tools.index.description')]
final class IndexAgentsTool extends IndexTool
{
    protected string $name = 'agents_index';

    #[Override]
    protected function query(Request $request): Builder
    {
        return Agent::query()->newestNumberFirst();
    }

    #[Override]
    protected function itemOf(Model $record): array
    {
        return [
            'agent' => $record->number,
            'name' => $record->name,
            'model' => $record->model->key(),
        ];
    }

    #[Override]
    protected function filterType(): string
    {
        return AgentListFilter::class;
    }
}
