<?php

declare(strict_types=1);

namespace Domain\Plugins\Mcp;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\Option;
use App\Mcp\Contracts\ToolExtension;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Projects\Contracts\WorkingProjectReader;
use Override;

/**
 * Gives an agent the tools of the plugins that are on in the project it works in; none while nobody acts.
 */
final readonly class PluginToolExtension implements ToolExtension
{
    public function __construct(private CurrentActor $current, private WorkingProjectReader $working) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function tools(): array
    {
        return $this->current->acting()
            ->flatMap(fn (Actor $agent): Option => $this->working->projectOf($agent->actorId()))
            ->map(self::toolsIn(...))
            ->getOrElse([]);
    }

    /**
     * The tools of the plugins that are on for the project.
     *
     * @param  string  $projectId
     * @return list<DeclaredTool>
     */
    private static function toolsIn(string $projectId): array
    {
        $plugins = ProjectPlugin::queryUnder(Plugin::query())
            ->forProject($projectId)
            ->switchedOn()
            ->with('release')
            ->get();

        $tools = [];

        foreach ($plugins as $plugin) {
            array_push($tools, ...array_map(DeclaredTool::of($plugin, ?), $plugin->tools()));
        }

        return $tools;
    }
}
