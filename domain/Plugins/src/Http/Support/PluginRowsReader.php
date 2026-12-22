<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Support;

use App\Engine\Domains\ModelQuery;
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
use Illuminate\Database\Eloquent\Relations\HasMany;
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
            ->with(['releases', 'projectPlugins', 'newestCheckRun'])
            ->whereHas('releases')
            ->orderBy('key')
            ->limit(self::PLUGINS_LIMIT)
            ->get()
            ->toBase()
            ->map(self::rowOf(...));

        [$waiting, $installed] = $rows->partition(static fn (PluginRowData $row): bool => $row->step->isDefined());

        $groups = [
            self::groupOf(__('plugins.list.needs_you'), $waiting),
            self::groupOf(__('plugins.list.installed'), $installed),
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
        $plugins = Plugin::query()
            ->with(['releases' => static fn (HasMany $releases): HasMany => $releases->latest('id')])
            ->whereHas('releases', static fn (ModelQuery $releases): ModelQuery => $releases
                ->whereNull('approved_at')
                ->whereNull('revoked_at'))
            ->limit(self::PLUGINS_LIMIT)
            ->get();

        return $plugins->toBase()
            ->flatMap(static fn (Plugin $plugin): Collection => $plugin->releases->toBase())
            ->filter(static fn (PluginRelease $release): bool => $release->isStaged())
            ->map(self::lineOf(...))
            ->values()
            ->all();
    }

    /**
     * The line of a release that opens its review.
     */
    private static function lineOf(PluginRelease $release): PluginLineData
    {
        return PluginLineData::from([
            'name' => PluginPackage::nameIn($release->manifest),
            'line' => "{$release->version} · {$release->source_type->label()}",
            'href' => route('plugins.releases.show', [$release->plugin_id, $release->id]),
        ]);
    }

    /**
     * The group of the rows under the label.
     *
     * @param  Collection<int, PluginRowData>  $rows
     */
    private static function groupOf(string $label, Collection $rows): PluginGroupData
    {
        return PluginGroupData::from(['label' => $label, 'plugins' => $rows->values()->all()]);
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
            'step' => $standing->waiting()->map(static fn (PluginRelease $release): PluginStepData => self::stepTo(
                $release,
                $standing,
            )),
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

    /**
     * What the owner does about the release that waits: its review, or the page of a plugin that projects use, where each
     * of them is updated.
     */
    private static function stepTo(PluginRelease $waiting, ReleaseStanding $standing): PluginStepData
    {
        $label = $standing->current()->isUsable() ? __('plugins.list.update') : __('plugins.list.review');
        $href = $standing->isInUse()
            ? route('plugins.show', $waiting->plugin_id)
            : route('plugins.releases.show', [$waiting->plugin_id, $waiting->id]);

        return PluginStepData::from(['label' => $label, 'href' => $href]);
    }
}
