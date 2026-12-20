<?php

declare(strict_types=1);

namespace Domain\Skills\Mcp\Tools;

use App\Mcp\IndexTool;
use Domain\Skills\Http\Filters\SkillListFilter;
use Domain\Skills\Models\Skill;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * @extends IndexTool<Skill>
 */
#[Name('skills_index')]
#[Description('skills.mcp.tools.index.description')]
final class IndexSkillsTool extends IndexTool
{
    #[Override]
    protected function query(Request $request): Builder
    {
        return Skill::offeredQuery()->newestNumberFirst();
    }

    #[Override]
    protected function itemOf(Model $record): array
    {
        return [
            'name' => $record->name,
            'description' => $record->description,
        ];
    }

    #[Override]
    protected function filterType(): string
    {
        return SkillListFilter::class;
    }
}
