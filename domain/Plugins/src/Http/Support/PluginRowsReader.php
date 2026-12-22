<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Support;

use App\Engine\Options\Option;
use App\Http\Enums\StateTone;
use Domain\Plugins\Data\PluginGroupData;
use Domain\Plugins\Data\PluginLineData;
use Domain\Plugins\Data\PluginRowData;
use Domain\Plugins\Data\PluginStepData;
use Domain\Plugins\Data\StateLabelData;
use Domain\Plugins\Enums\ProjectPluginState;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginRelease;
use Domain\Plugins\Support\PluginPackage;
use Domain\Plugins\Support\ReleaseStanding;
use Illuminate\Support\Collection;

/**
 * Reads the rows of the list of plugins, those that need the owner first.
 */
final readonly class PluginRowsReader
{
    /**
     * The most plugins the list shows.
     */
    private const int PLUGINS_LIMIT = 200;

    /**
     * The groups of the list, an empty one left out.
     *
     * @return list<PluginGroupData>
     */
    public function groups(): array
    {
        $rows = Plugin::query()
            ->listed()
            ->limit(self::PLUGINS_LIMIT)
            ->get()
            ->toBase()
            ->map(self::rowOf(...));

        [$waiting, $installed] = $rows->partition(static fn (PluginRowData $row): bool => $row->step->isDefined());

        $groups = [
            PluginGroupData::of(__('plugins.list.needs_you'), $waiting),
            PluginGroupData::of(__('plugins.list.installed'), $installed),
        ];

        return array_values(array_filter($groups, static fn (PluginGroupData $group): bool => $group->plugins !== []));
    }

    /**
     * The staged releases that wait for their review, the newest first.
     *
     * @return list<PluginLineData>
     */
    public function toReview(): array
    {
        $releases = Plugin::query()->withReleaseToReview()->limit(self::PLUGINS_LIMIT)->get()->toBase()
            ->flatMap(static fn (Plugin $plugin): Collection => $plugin->releases->toBase())
            ->filter(static fn (PluginRelease $release): bool => $release->isStaged());

        return array_values(PluginLineData::collect($releases->all()));
    }

    /**
     * The row of the plugin.
     */
    private static function rowOf(Plugin $plugin): PluginRowData
    {
        $standing = ReleaseStanding::of($plugin);
        $current = $standing->current();

        return PluginRowData::from([
            'id' => $plugin->id,
            'name' => PluginPackage::nameIn($current->manifest),
            'source' => $current->source_type->label(),
            'version' => $current->version,
            'projects' => self::projectsOf($plugin),
            'state' => self::stateOf($plugin, $current),
            'step' => $standing->waiting()->map(PluginStepData::to(?, $standing)),
            'href' => self::addressOf($plugin, $current),
        ]);
    }

    /**
     * The page of the plugin, or the review of its release while none is approved.
     */
    private static function addressOf(Plugin $plugin, PluginRelease $current): string
    {
        if ($current->isStaged()) {
            return route('plugins.releases.show', [$plugin->id, $current->id]);
        }

        return route('plugins.show', $plugin->id);
    }

    /**
     * How many projects use the plugin, in words.
     */
    private static function projectsOf(Plugin $plugin): string
    {
        $on = $plugin->projectPlugins->where('state', ProjectPluginState::On)->count();

        return match (true) {
            $plugin->projectPlugins->isEmpty() => __('plugins.values.none'),
            $on === 0 => __('plugins.values.off'),
            default => trans_choice('plugins.list.projects', $on),
        };
    }

    /**
     * The last check of the plugin, or where its release stands while it is not approved.
     */
    private static function stateOf(Plugin $plugin, PluginRelease $current): StateLabelData
    {
        if (! $current->isUsable()) {
            return StateLabelData::fromPluginReleaseStatus($current->status());
        }

        return Option::fromValue($plugin->newestCheckRun)
            ->map(StateLabelData::fromPluginCheckRun(...))
            ->getOrCall(static fn (): StateLabelData => StateLabelData::from([
                'label' => __('plugins.states.no_checks'),
                'tone' => StateTone::Waiting,
            ]));
    }
}
