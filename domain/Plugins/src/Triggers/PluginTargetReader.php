<?php

declare(strict_types=1);

namespace Domain\Plugins\Triggers;

use App\Engine\Options\Option;
use Domain\Plugins\Dto\PluginManifest;
use Domain\Plugins\Dto\PluginTarget;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Plugins\Support\SwitchedOnPluginReader;
use Illuminate\Container\Attributes\Scoped;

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

    public function __construct(private readonly SwitchedOnPluginReader $plugins) {}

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
        $targets = [];

        foreach ($this->plugins->plugins() as $chosen) {
            foreach ($this->targetOf($chosen->plugin_id) as $target) {
                $targets[] = $target;
            }
        }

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
        $chosen = ProjectPlugin::queryUnder(Plugin::query())
            ->forPlugin($pluginId)
            ->switchedOn()
            ->with('release')
            ->latest('updated_at')
            ->get();

        $tools = [];

        foreach ($chosen as $plugin) {
            foreach ($plugin->tools() as $tool) {
                $tools[$tool->name] ??= $tool;
            }
        }

        return Option::fromValue($chosen->first())->map(static fn (ProjectPlugin $latest): PluginTarget => new PluginTarget(
            $pluginId,
            PluginManifest::of($latest->release->manifest)->name,
            array_values($tools),
        ));
    }
}
