<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Docker\Exceptions\ImageBuildFailed;
use App\Engine\Docker\Exceptions\ImageFetchFailed;
use App\Engine\Options\Option;
use App\Http\Support\WaitingRequests;
use Domain\Plugins\Commands\StartToolRun\StartToolRunCommand;
use Domain\Plugins\Dto\CheckerDescription;
use Domain\Plugins\Dto\PendingCopy;
use Domain\Plugins\Dto\PluginManifest;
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
        private ToolCallerReader $callers,
        private CopyRequester $copies,
        private CurrentActor $current,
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

        if ($this->callers->isCopyElsewhere($tool)) {
            return $this->sendCopy($plugin, $tool, $input);
        }

        $outcome = $this->waiting->run(fn (): ToolOutcome => $this->outcomeOf($plugin, $tool, $input))
            ->getOrCall(static fn (): ToolOutcome => ToolOutcome::failed(__('plugins.mcp.declared_tool.busy')));

        if ($outcome->hasFailed) {
            return Response::error($outcome->text);
        }

        return Response::text($outcome->text);
    }

    /**
     * What a tool prints for the call that waited for the agent's copy, or why it failed.
     *
     * @param  ProjectPlugin  $plugin
     * @param  PendingCopy  $call
     * @param  list<Mount>  $copy
     * @return string
     */
    public function textFor(ProjectPlugin $plugin, PendingCopy $call, array $copy): string
    {
        $tool = array_find($plugin->tools(), static fn (PluginToolDescription $one): bool => $one->name === $call->toolName);

        if ($tool === null) {
            return self::unreadablePrompt();
        }

        return $this->outcomeOf($plugin, $tool, $call->input, $copy)->text;
    }

    /**
     * Asks the agent's machine for its copy, and says that the answer follows.
     *
     * @param  ProjectPlugin  $plugin
     * @param  PluginToolDescription  $tool
     * @param  array<string, mixed>  $input
     * @return Response
     */
    private function sendCopy(ProjectPlugin $plugin, PluginToolDescription $tool, array $input): Response
    {
        $isAsked = $this->current->acting()
            ->map(static fn (Actor $actor): PendingCopy => new PendingCopy(
                $plugin->plugin_id,
                $plugin->id,
                $tool->name,
                $input,
                $actor->actorId(),
            ))
            ->filter(fn (PendingCopy $call): bool => $this->copies->request($plugin, $call))
            ->isDefined();

        if (! $isAsked) {
            return Response::error(__('plugins.refused.copy_elsewhere'));
        }

        return Response::text(__('plugins.mcp.declared_tool.sending'));
    }

    /**
     * What came of a tool that runs at once, in its container.
     *
     * @param  ProjectPlugin  $plugin
     * @param  PluginToolDescription  $tool
     * @param  array<string, mixed>  $input
     * @param  list<Mount>  $copy  the agent's copy as a machine sent it; empty to look for it on the server
     * @return ToolOutcome
     */
    public function outcomeOf(
        ProjectPlugin $plugin,
        PluginToolDescription $tool,
        array $input,
        array $copy = [],
    ): ToolOutcome {
        try {
            $files = $this->named->filesFor($plugin, $tool, $input);
            $names = $this->named->projectNamesOf($plugin);
            $caller = $this->callers->callerOf($plugin, $tool, $copy);

            $result = $this->container->resultOf(
                $plugin->release,
                $tool->command,
                $input,
                namedFiles: $files,
                projectNames: $names,
                caller: $caller,
                image: PluginManifest::of($plugin->release->manifest)->checker
                    ->flatMap(static fn (CheckerDescription $checker): Option => $checker->checkImage),
            );

            return ToolOutcome::ofResult($result);
        } catch (PluginRefused $refusal) {
            return ToolOutcome::failed($refusal->getMessage());
        } catch (ImageBuildFailed|ImageFetchFailed) {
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

    /**
     * What the agent reads when the copy could not be read.
     */
    private static function unreadablePrompt(): string
    {
        return __('plugins.prompts.copy.unreadable');
    }
}
