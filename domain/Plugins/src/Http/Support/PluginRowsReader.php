<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Support;

use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Enums\StateTone;
use App\Http\Menus\Data\MenuReferenceData;
use Domain\Plugins\Data\PluginLineData;
use Domain\Plugins\Data\PluginListItemData;
use Domain\Plugins\Data\PluginStepData;
use Domain\Plugins\Data\PluginUpdateCheckData;
use Domain\Plugins\Data\StateLabelData;
use Domain\Plugins\Dto\PluginManifest;
use Domain\Plugins\Enums\ProjectPluginState;
use Domain\Plugins\Http\Menus\PluginMenu;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginRelease;
use Domain\Plugins\Support\ReleaseStanding;
use Illuminate\Support\Collection;

/**
 * Reads the rows of the list of plugins, those that need the owner first.
 */
final readonly class PluginRowsReader
{
    /**
     * The most plugins read at once.
     */
    private const int PLUGINS_LIMIT = 200;

    /**
     * The ids of the plugins that wait for the owner.
     *
     * @return list<string>
     */
    public function waitingIds(): array
    {
        return Plugin::query()
            ->withStanding()
            ->limit(self::PLUGINS_LIMIT)
            ->get()
            ->toBase()
            ->filter(static fn (Plugin $plugin): bool => ReleaseStanding::of($plugin)->waiting()->isDefined())
            ->pluck('id')
            ->values()
            ->all();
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
     * The plugin as the list shows it.
     */
    public function itemOf(Plugin $plugin): PluginListItemData
    {
        $standing = ReleaseStanding::of($plugin);
        $current = $standing->current();
        $check = PluginUpdateCheckData::forPlugin($plugin);
        $menu = MenuReferenceData::to(PluginMenu::class, $plugin->id);
        $updateLabel = $check->flatMap(static fn (PluginUpdateCheckData $update): Option => $update->label);

        return PluginListItemData::from([
            'key' => $plugin->id,
            'label' => PluginManifest::nameIn($current->manifest),
            'line' => $current->source_type->label(),
            'icon' => Icon::Plug,
            'version' => $current->version,
            'projects' => self::projectsOf($plugin),
            'state' => self::stateOf($plugin, $current),
            'step' => $standing->waiting()->map(PluginStepData::to(?, $standing)),
            'href' => self::addressOf($plugin, $current),
            'contextMenu' => $menu,
            'updateLabel' => $updateLabel,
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
