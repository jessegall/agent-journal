<?php

declare(strict_types=1);

namespace Domain\Plugins\Mcp\Tools;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\JournalOwners;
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
    public function __construct(private readonly CurrentActor $current, private readonly JournalOwners $owners) {}

    /**
     * The plugins of the journal, for its owners and the agents that work for them alone.
     */
    #[Override]
    protected function query(Request $request): Builder
    {
        $plugins = Plugin::query()->inKeyOrder();

        if (! $this->owners->standBehind($this->current->actor())) {
            $plugins->whereKey([]);
        }

        return $plugins;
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
