<?php

declare(strict_types=1);

namespace Domain\Plugins\Mcp\Tools;

use App\Mcp\IndexTool;
use Domain\Plugins\Http\Filters\PluginListFilter;
use Domain\Plugins\Models\Plugin;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * @extends IndexTool<Plugin>
 */
#[Name('plugins_index')]
#[Description('plugins.mcp.tools.index.description')]
final class IndexPluginsTool extends IndexTool
{
    #[Override]
    protected function query(Request $request): Builder
    {
        return Plugin::query()->orderBy('key');
    }

    #[Override]
    protected function itemOf(Model $record): array
    {
        return [
            'key' => $record->key,
            'status' => $record->status->value,
            'source' => $record->source,
        ];
    }

    #[Override]
    protected function filterType(): string
    {
        return PluginListFilter::class;
    }
}
