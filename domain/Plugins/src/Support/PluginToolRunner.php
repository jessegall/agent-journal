<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Docker\Exceptions\ImageBuildFailed;
use Domain\Plugins\Commands\StartPluginCheck\StartPluginCheckCommand;
use Domain\Plugins\Dto\PluginToolDescription;
use Domain\Plugins\Enums\PluginToolRun;
use Domain\Plugins\Enums\RunReach;
use Domain\Plugins\Models\ProjectPlugin;
use Laravel\Mcp\Response;

/**
 * Runs a tool of a plugin for an agent: as a check of the project the agent reads later, or at once in a container.
 */
final readonly class PluginToolRunner
{
    /**
     * The field by which an agent chooses between what changed and the whole project.
     */
    private const string REACH_FIELD = 'reach';

    /**
     * The most characters of what a tool printed that an agent reads.
     */
    private const int OUTPUT_LIMIT = 20_000;

    public function __construct(private CommandBus $commands, private PluginToolContainer $container) {}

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
            return $this->startCheck($plugin, $input);
        }

        try {
            return self::responseOf($this->container->resultOf($plugin->release, $tool, $input));
        } catch (ImageBuildFailed) {
            return Response::error(__('plugins.mcp.declared_tool.unavailable'));
        }
    }

    /**
     * Starts the check of the plugin on the project, and says how to read it.
     *
     * @param  ProjectPlugin  $plugin
     * @param  array<string, mixed>  $input
     * @return Response
     */
    private function startCheck(ProjectPlugin $plugin, array $input): Response
    {
        $isNarrow = ($input[self::REACH_FIELD] ?? null) === RunReach::Changes->value;
        $reach = $isNarrow ? RunReach::Changes : RunReach::Project;
        $run = $this->commands->dispatch(new StartPluginCheckCommand($plugin->plugin_id, $plugin->project_id, $reach));

        return Response::text(__('plugins.mcp.declared_tool.started', ['run' => $run->id]));
    }

    /**
     * What the command printed, or its errors when it failed.
     */
    private static function responseOf(ContainerResult $result): Response
    {
        if ($result->hasExitedWith(0)) {
            return Response::text(mb_strimwidth($result->output, 0, self::OUTPUT_LIMIT, '…'));
        }

        if ($result->exitCode->isEmpty()) {
            return Response::error(__('plugins.mcp.declared_tool.out_of_time'));
        }

        $errors = $result->errors->getOrElse($result->output);

        return Response::error(mb_strimwidth($errors, 0, self::OUTPUT_LIMIT, '…'));
    }
}
