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
use Override;

/**
 * @extends IndexTool<Project>
 */
#[Description('projects.mcp.tools.index.description')]
final class IndexProjectsTool extends IndexTool
{
    protected string $name = 'projects_index';

    #[Override]
    protected function query(Request $request): Builder
    {
        return Project::query()->newestNumberFirst();
    }

    #[Override]
    protected function itemOf(Model $record): array
    {
        return [
            'project' => $record->number,
            'name' => $record->name,
        ];
    }

    #[Override]
    protected function filterType(): string
    {
        return ProjectListFilter::class;
    }
}
