<?php

declare(strict_types=1);

namespace Domain\Plugins\Dashboards;

use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Docker\Exceptions\ImageBuildFailed;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Plugins\Dto\DashboardDescription;
use Domain\Plugins\Dto\PluginManifest;
use Domain\Plugins\Exceptions\DashboardRefused;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Plugins\Support\PluginToolContainer;
use Illuminate\Support\Str;

/**
 * Runs the command of a plugin that prints its dashboard, and reads what it printed.
 */
final readonly class DashboardCommandRunner
{
    /**
     * The most characters of a command's own errors that are kept.
     */
    private const int FAILURE_LIMIT = 300;

    public function __construct(
        private PluginToolContainer $container,
        private DashboardReader $reader,
        private DashboardInputBuilder $input,
    ) {}

    /**
     * The dashboard the plugin prints for the project now.
     *
     * @param  ProjectPlugin  $choice
     * @return Dashboard
     *
     * @throws DashboardRefused
     */
    public function run(ProjectPlugin $choice): Dashboard
    {
        $description = PluginManifest::of($choice->release->manifest)->dashboard
            ->filter($choice->isOn(...))
            ->getOrThrow(DashboardRefused::unavailable());

        try {
            return $this->reader->read($this->printedBy($description, $choice), self::toolsOf($choice));
        } catch (PluginRefused $refused) {
            throw DashboardRefused::refusedWith($refused);
        } catch (ImageBuildFailed $failed) {
            throw DashboardRefused::notStarted($failed);
        }
    }

    /**
     * What the command printed; refused when it failed or did not end in time.
     */
    private function printedBy(DashboardDescription $description, ProjectPlugin $choice): string
    {
        $manifest = PluginManifest::of($choice->release->manifest);

        if ($manifest->needsUpdate()) {
            throw PluginRefused::needsUpdate($choice->release->version, route('plugins.show', $choice->plugin_id));
        }

        $run = $choice->root->checkRuns()->newestOfProject($choice->project_id)->withResult()->option();

        $result = $this->container->resultOf(
            $choice->release,
            $description->command,
            $this->input->inputFor($choice, $run),
            $this->copyFor($description, $run),
            image: $manifest->checkImage(),
        );

        if ($result->hasExitedWith(0)) {
            return $result->output;
        }

        throw self::failureOf($result);
    }

    /**
     * The names of the fields of each tool a button may run, by the id of the tool.
     *
     * @param  ProjectPlugin  $choice
     * @return array<string, list<string>>
     */
    private static function toolsOf(ProjectPlugin $choice): array
    {
        $fields = [];

        foreach ($choice->tools() as $tool) {
            $fields[$tool->id] = $tool->fieldNames();
        }

        return $fields;
    }

    /**
     * The copy of the project the newest check read, for a command that names the project; refused without one.
     *
     * @param  DashboardDescription  $description
     * @param  Option<PluginCheckRun>  $run
     * @return Option<string>
     */
    private function copyFor(DashboardDescription $description, Option $run = new None()): Option
    {
        if (! $description->readsProject()) {
            return new None();
        }

        $folder = $run->flatMap(
            static fn (PluginCheckRun $newest): Option => Option::fromValue($newest->snapshot_folder),
        );

        return new Some($folder->getOrThrow(DashboardRefused::notChecked()));
    }

    /**
     * Why the command gave no dashboard: no time left, or its own last errors.
     */
    private static function failureOf(ContainerResult $result): DashboardRefused
    {
        if ($result->exitCode->isEmpty()) {
            return DashboardRefused::outOfTime();
        }

        $errors = $result->errors->getOrElse($result->output);

        return DashboardRefused::failed(Str::limit(Str::squish($errors), self::FAILURE_LIMIT, '…'));
    }
}
