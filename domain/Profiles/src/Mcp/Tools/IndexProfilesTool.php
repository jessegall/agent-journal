<?php

declare(strict_types=1);

namespace Domain\Profiles\Mcp\Tools;

use App\Mcp\IndexTool;
use Domain\Profiles\Http\Filters\ProfileListFilter;
use Domain\Profiles\Models\Profile;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

/**
 * @extends IndexTool<Profile>
 */
#[Description('profiles.mcp.tools.index.description')]
final class IndexProfilesTool extends IndexTool
{
    protected string $name = 'profiles_index';

    #[Override]
    protected function query(Request $request): Builder
    {
        return Profile::query()->offered()->newestNumberFirst();
    }

    #[Override]
    protected function itemOf(Model $record): array
    {
        return [
            'profile' => $record->number,
            'name' => $record->name,
            'brief' => $record->brief,
            'canDispatchSubagents' => $record->access->canDispatchSubagents,
            'canDispatchNativeSubagents' => $record->access->canDispatchNativeSubagents,
        ];
    }

    #[Override]
    protected function filterType(): string
    {
        return ProfileListFilter::class;
    }
}
