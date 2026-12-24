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
use Domain\Plugins\Models\PluginDashboard;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Plugins\Support\PluginToolContainer;
use Illuminate\Support\Str;

/**
 * Runs the command of a plugin that prints its dashboard, and keeps what it printed or why that failed.
 */
final readonly class DashboardMaker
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
     * Makes the dashboard anew. The last good one stays when it fails.
     */
    public function make(PluginDashboard $dashboard): void
    {
        $choice = $dashboard->projectPlugin;

        try {
            $description = PluginManifest::of($choice->release->manifest)->dashboard
                ->filter($choice->isOn(...))
                ->getOrThrow(DashboardRefused::unavailable());

            $dashboard->keep($this->reader->read($this->printedBy($description, $choice)));
        } catch (DashboardRefused|PluginRefused $refused) {
            $dashboard->failWith($refused->getMessage());
        } catch (ImageBuildFailed) {
            $dashboard->failWith(__('plugins.dashboard.refused.not_started'));
        }
    }

    /**
     * What the command printed; refused when it failed or did not end in time.
     */
    private function printedBy(DashboardDescription $description, ProjectPlugin $choice): string
    {
        $run = PluginCheckRun::queryUnder($choice->root->newQuery())
            ->newestOfProject($choice->project_id)
            ->withResult()
            ->option();

        $result = $this->container->resultOf(
            $choice->release,
            $description->command,
            $this->input->inputFor($choice, $run),
            $this->copyFor($description, $run),
        );

        if ($result->hasExitedWith(0)) {
            return $result->output;
        }

        throw self::failureOf($result);
    }

    /**
     * The copy of the project the newest check read, for a command that names the project; refused without one.
     *
     * @param  DashboardDescription  $description
     * @param  Option<PluginCheckRun>  $run
     * @return Option<string>
     */
    private function copyFor(DashboardDescription $description, Option $run): Option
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
