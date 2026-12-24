<?php

declare(strict_types=1);

namespace Domain\Plugins\Mcp;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Mcp\Contracts\ToolExtension;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Projects\Contracts\WorkingProjectReader;
use Override;

/**
 * Gives an agent the tools of the plugins that are on in the project it works in.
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
        $tools = [];

        foreach ($this->working->projectOf($this->current->actor()->actorId()) as $project) {
            $plugins = ProjectPlugin::query()->forProject($project->id)->switchedOn()->with('release')->get();

            foreach ($plugins as $plugin) {
                array_push($tools, ...array_map(DeclaredTool::of($plugin, ?), $plugin->tools()));
            }
        }

        return $tools;
    }
}
