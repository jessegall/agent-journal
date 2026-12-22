<?php

declare(strict_types=1);

namespace Domain\Projects\Mcp\Tools;

use App\Mcp\IndexTool;
use Domain\Projects\Http\Filters\ProjectListFilter;
use Domain\Projects\Models\Project;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * @extends IndexTool<Project>
 */
#[Name('projects_index')]
#[Description('projects.mcp.tools.index.description')]
final class IndexProjectsTool extends IndexTool
{
    #[Override]
    protected function query(Request $request): Builder
    {
        return Project::query()->newestNumberFirst();
    }

    #[Override]
    protected function itemOf(Model $record): array
    {
        return [
            'name' => $record->name,
            'docker' => $record->is_docker_allowed ? 'on' : 'off',
        ];
    }

    #[Override]
    protected function filterType(): string
    {
        return ProjectListFilter::class;
    }
}
