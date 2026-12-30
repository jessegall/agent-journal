<?php

declare(strict_types=1);

namespace Domain\Plugins\Jobs;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Options\Some;
use Domain\Plugins\Commands\FinishPluginUpdateCheck\FinishPluginUpdateCheckCommand;
use Domain\Plugins\Commands\StagePluginRelease\StagePluginReleaseCommand;
use Domain\Plugins\Dto\PluginUpdate;
use Domain\Plugins\Enums\PluginUpdateStatus;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Support\OwnerOnly;
use Domain\Plugins\Support\PluginUpdateFinder;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Tries;
use Throwable;

/**
 * Checks the source and stages a newer release for review if one is available.
 */
#[Tries(1)]
final class CheckPluginUpdate implements Job, ShouldQueue
{
    public string $connection = 'long';

    public function __construct(public string $pluginId, public string $key, public string $actorId) {}

    /**
     * Runs the check as the owner who requested it and records the result for the page.
     */
    public function handle(CurrentActor $current, PluginUpdateFinder $finder, CommandBus $commands): void
    {
        $checking = Plugin::findById($this->pluginId)
            ->filter(fn (Plugin $plugin): bool => $plugin->isCheckingUpdate($this->key));

        foreach ($checking as $plugin) {
            $this->finish($current, $finder, $commands, $plugin);
        }
    }

    /**
     * Checks the source and records its outcome while the plugin still exists.
     */
    private function finish(
        CurrentActor $current,
        PluginUpdateFinder $finder,
        CommandBus $commands,
        Plugin $plugin,
    ): void {
        try {
            $status = $current->actingAs(
                $this->actorId,
                fn (): PluginUpdateStatus => $this->stageNewest($current, $plugin, $finder, $commands),
            );
        } catch (PluginRefused $refused) {
            $status = $refused->refusal === 'plugin.unreachable'
                ? PluginUpdateStatus::Unreachable
                : PluginUpdateStatus::Refused;
        } catch (Throwable $error) {
            report($error);

            $status = PluginUpdateStatus::Refused;
        }

        $pluginId = new Some($plugin->id);

        $commands->dispatch(new FinishPluginUpdateCheckCommand($this->key, $status, $pluginId));
    }

    /**
     * Finds and stages the newest eligible release as the requesting owner.
     */
    private function stageNewest(
        CurrentActor $current,
        Plugin $plugin,
        PluginUpdateFinder $finder,
        CommandBus $commands,
    ): PluginUpdateStatus {
        OwnerOnly::assert($current->actor());

        foreach ($plugin->updateSource() as $source) {
            $latest = $finder->latestOf($source, $plugin->allowsUpdatePreReleases());

            foreach ($latest as [$name, $version, $candidateSource]) {
                if ($plugin->hasOlderReleasesThan($version)) {
                    $update = new PluginUpdate($plugin->id, $this->key, $name, $candidateSource);
                    $candidate = new Some($update);

                    $commands->dispatch(new StagePluginReleaseCommand($candidateSource, $candidate));

                    return PluginUpdateStatus::Ready;
                }
            }
        }

        return PluginUpdateStatus::UpToDate;
    }
}
