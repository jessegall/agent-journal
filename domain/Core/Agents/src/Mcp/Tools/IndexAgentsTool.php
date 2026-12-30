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
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * @extends IndexTool<Agent>
 */
#[Name('agents_index')]
#[Description('agents.mcp.tools.index.description')]
final class IndexAgentsTool extends IndexTool
{
    #[Override]
    protected function query(Request $request): Builder
    {
        return Agent::query()->listed()->newestNumberFirst();
    }

    #[Override]
    protected function itemOf(Model $record): array
    {
        $agent = $record->asResource();
        $running = $agent->reportedModel->map(static fn (): array => ['runningModel' => $agent->modelLabel()]);

        return [
            'name' => $record->name,
            'model' => $record->model->key(),
            ...$running->getOrElse([]),
        ];
    }

    #[Override]
    protected function filterType(): string
    {
        return AgentListFilter::class;
    }
}
