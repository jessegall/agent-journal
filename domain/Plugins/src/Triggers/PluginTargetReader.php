<?php

declare(strict_types=1);

namespace Domain\Plugins\Triggers;

use App\Engine\Domains\ModelQuery;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Carbon\CarbonInterface;
use Domain\Plugins\Dto\PluginManifest;
use Domain\Plugins\Dto\PluginTarget;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\ProjectPlugin;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Collection;

/**
 * Reads the plugins that are on and their tools, each once however many conditions name it.
 */
#[Scoped]
final class PluginTargetReader
{
    /**
     * What each plugin read so far offers, by its id.
     *
     * @var array<string, Option<PluginTarget>>
     */
    private array $targets = [];

    /**
     * Every plugin that is on, once it was read whole.
     *
     * @var Option<list<PluginTarget>>
     */
    private Option $listed;

    public function __construct()
    {
        $this->listed = new None();
    }

    /**
     * The plugin with the tools of every release that is on in a project; none when it is on nowhere.
     *
     * @param  string  $pluginId
     * @return Option<PluginTarget>
     */
    public function targetOf(string $pluginId): Option
    {
        return $this->targets[$pluginId] ??= self::read($pluginId);
    }

    /**
     * Every plugin that is on in some project.
     *
     * @return list<PluginTarget>
     */
    public function all(): array
    {
        foreach ($this->listed as $listed) {
            return $listed;
        }

        $targets = array_values(self::targetsIn(ProjectPlugin::queryUnder(Plugin::query())));

        foreach ($targets as $target) {
            $this->targets[$target->pluginId] = new Some($target);
        }

        $this->listed = new Some($targets);

        return $targets;
    }

    /**
     * The plugin with its tools; none when it is on in no project.
     *
     * @param  string  $pluginId
     * @return Option<PluginTarget>
     */
    private static function read(string $pluginId): Option
    {
        $choices = ProjectPlugin::queryUnder(Plugin::query())->forPlugin($pluginId);

        return Option::fromArraysValue(self::targetsIn($choices), $pluginId);
    }

    /**
     * The plugins that are on among the choices, by their id, reading each release of a plugin once however many
     * projects it is on in.
     *
     * @param  ModelQuery<ProjectPlugin>  $choices
     * @return array<string, PluginTarget>
     */
    private static function targetsIn(ModelQuery $choices): array
    {
        return $choices
            ->switchedOn()
            ->distinct('plugin_id', 'release_id')
            ->orderBy('plugin_id')
            ->orderBy('release_id')
            ->latest('updated_at')
            ->orderBy('id')
            ->with('release')
            ->inParts()
            ->collect()
            ->groupBy('plugin_id')
            ->map(self::targetFrom(...))
            ->all();
    }

    /**
     * The plugin with the name of its latest release and the tools of all of them.
     *
     * @param  Collection<int, ProjectPlugin>  $releases  one choice of one plugin for each of its releases
     * @return PluginTarget
     */
    private static function targetFrom(Collection $releases): PluginTarget
    {
        $latestFirst = $releases->sortByDesc(static fn (ProjectPlugin $choice): CarbonInterface => $choice->updated_at);
        $latest = $latestFirst->firstOrFail();
        $tools = [];

        foreach ($latestFirst as $choice) {
            foreach ($choice->tools() as $tool) {
                $tools[$tool->name] ??= $tool;
            }
        }

        return new PluginTarget(
            $latest->plugin_id,
            PluginManifest::of($latest->release->manifest)->name,
            array_values($tools),
        );
    }
}
