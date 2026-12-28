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
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * @extends IndexTool<Profile>
 */
#[Name('profiles_index')]
#[Description('profiles.mcp.tools.index.description')]
final class IndexProfilesTool extends IndexTool
{
    #[Override]
    protected function query(Request $request): Builder
    {
        return Profile::query()
            ->withWaitingAddresses()
            ->offered()
            ->newestNumberFirst();
    }

    #[Override]
    protected function itemOf(Model $record): array
    {
        return [
            'name' => $record->name,
            'brief' => $record->brief,
            'onlyReads' => $record->access->onlyReads,
            'canStartAgents' => $record->access->canStartAgents,
            'canStartNativeAgents' => $record->access->canStartNativeAgents,
            'canOpenAddresses' => $record->access->canOpenAddresses,
            'addresses' => $record->access->addressLabels(),
            'waitingAddresses' => $record->waitingAddressRequests->flatMap->addressLabels()->all(),
        ];
    }

    #[Override]
    protected function filterType(): string
    {
        return ProfileListFilter::class;
    }
}
