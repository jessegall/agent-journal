<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Mcp\Contracts\ToolGroupSource;
use App\Mcp\ToolGroup;
use Domain\Plugins\Dto\PluginManifest;
use Domain\Plugins\Mcp\DeclaredTool;
use Domain\Plugins\Models\Plugin;
use Override;

/**
 * Lists the tools of the plugins that are on, each under its plugin.
 */
final readonly class PluginToolGroupSource implements ToolGroupSource
{
    /**
     * What stands before the key of a plugin, so it is no key of a domain.
     */
    private const string PREFIX = 'plugin-';

    public function __construct(private SwitchedOnPluginReader $plugins) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function groups(): array
    {
        $groups = [];

        foreach ($this->plugins->plugins() as $plugin) {
            $tools = array_map(DeclaredTool::of($plugin, ?), $plugin->tools());

            if ($tools !== []) {
                $manifest = PluginManifest::of($plugin->release->manifest);

                $groups[] = ToolGroup::of(self::keyOf($plugin->root), $manifest->name, $tools);
            }
        }

        return $groups;
    }

    /**
     * What the plugin is called in an address of the help.
     */
    public static function keyOf(Plugin $plugin): string
    {
        return self::PREFIX.$plugin->key;
    }
}
