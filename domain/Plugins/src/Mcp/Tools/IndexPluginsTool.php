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
    protected bool $isNumbered = false;

    public function __construct(private readonly CurrentActor $current, private readonly JournalOwners $owners) {}

    /**
     * The plugins of the journal, for its owners and the agents that work for them alone.
     */
    #[Override]
    protected function query(Request $request): Builder
    {
        $plugins = Plugin::query()->inKeyOrder()->with(['releases', 'projectPlugins']);

        if (! $this->owners->standBehind($this->current->actor())) {
            $plugins->whereKey([]);
        }

        return $plugins;
    }

    #[Override]
    protected function itemOf(Model $record): array
    {
        return [
            'id' => $record->id,
            'name' => self::nameOf($record),
            'key' => $record->key,
            'source' => $record->source,
        ];
    }

    /**
     * The name the release that counts gives the plugin, and its key while it has no release.
     */
    private static function nameOf(Plugin $plugin): string
    {
        if ($plugin->releases->isEmpty()) {
            return $plugin->key;
        }

        return $plugin->displayName();
    }

    #[Override]
    protected function filterType(): string
    {
        return PluginListFilter::class;
    }
}
