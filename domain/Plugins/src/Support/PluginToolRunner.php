<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Docker\Exceptions\ImageBuildFailed;
use App\Http\Support\WaitingRequests;
use Domain\Plugins\Commands\StartToolRun\StartToolRunCommand;
use Domain\Plugins\Dto\PluginToolDescription;
use Domain\Plugins\Dto\ToolOutcome;
use Domain\Plugins\Enums\PluginToolRun;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Models\ProjectPlugin;
use Laravel\Mcp\Response;

/**
 * Runs a tool of a plugin, for an agent or for a button of a dashboard: as a check of the project the agent reads later, or at once in a container.
 */
final readonly class PluginToolRunner
{
    public function __construct(
        private CommandBus $commands,
        private PluginToolContainer $container,
        private NamedFileReader $named,
        private WaitingRequests $waiting,
    ) {}

    /**
     * What the tool gives the agent.
     *
     * @param  ProjectPlugin  $plugin
     * @param  PluginToolDescription  $tool
     * @param  array<string, mixed>  $input
     * @return Response
     */
    public function run(ProjectPlugin $plugin, PluginToolDescription $tool, array $input): Response
    {
        if ($tool->runs->is(PluginToolRun::Process)) {
            return $this->startRun($plugin, $tool, $input);
        }

        $outcome = $this->waiting->run(fn (): ToolOutcome => $this->outcomeOf($plugin, $tool, $input))
            ->getOrCall(static fn (): ToolOutcome => ToolOutcome::failed(__('plugins.mcp.declared_tool.busy')));

        if ($outcome->hasFailed) {
            return Response::error($outcome->text);
        }

        return Response::text($outcome->text);
    }

    /**
     * What came of a tool that runs at once, in its container.
     *
     * @param  ProjectPlugin  $plugin
     * @param  PluginToolDescription  $tool
     * @param  array<string, mixed>  $input
     * @return ToolOutcome
     */
    public function outcomeOf(ProjectPlugin $plugin, PluginToolDescription $tool, array $input): ToolOutcome
    {
        try {
            $files = $this->named->filesFor($plugin, $tool, $input);
            $names = $this->named->projectNamesOf($plugin);

            $result = $this->container->resultOf(
                $plugin->release,
                $tool->command,
                $input,
                namedFiles: $files,
                projectNames: $names,
            );

            return ToolOutcome::ofResult($result);
        } catch (PluginRefused $refusal) {
            return ToolOutcome::failed($refusal->getMessage());
        } catch (ImageBuildFailed) {
            return ToolOutcome::failed(__('plugins.mcp.declared_tool.unavailable'));
        }
    }

    /**
     * Starts the check of the plugin on the project, and says how to read it. What it reads is what the agent gave, else
     * the default the plugin names, else the whole project.
     *
     * @param  ProjectPlugin  $plugin
     * @param  PluginToolDescription  $tool
     * @param  array<string, mixed>  $input
     * @return Response
     */
    private function startRun(ProjectPlugin $plugin, PluginToolDescription $tool, array $input): Response
    {
        $reach = $tool->reachOf($input);
        $run = $this->commands->dispatch(new StartToolRunCommand($plugin->plugin_id, $plugin->id, $reach));

        return Response::text(__('plugins.mcp.declared_tool.started', ['run' => $run->id]));
    }
}
