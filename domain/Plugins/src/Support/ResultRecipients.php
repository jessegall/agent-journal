<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Models\User;
use Domain\Plugins\Enums\ProjectPluginState;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Projects\Contracts\WorkingProjectReader;

/**
 * Says who may read a check run and be told its result now, asked again at each read and each delivery: an owner of
 * the journal, or the actor that started it while the plugin is still on for its project under the run's grant and
 * the actor still works in the checkout the run checked. Anyone else gets nothing of it.
 */
final readonly class ResultRecipients
{
    public function __construct(private WorkingProjectReader $working) {}

    /**
     * Whether the actor may read the run and its findings now.
     */
    public function mayRead(string $actorId, PluginCheckRun $run): bool
    {
        return User::ownsJournal($actorId) || $this->isStarterWithAccess($actorId, $run);
    }

    /**
     * Whether the actor started the run and still has the access it was started with.
     */
    private function isStarterWithAccess(string $actorId, PluginCheckRun $run): bool
    {
        $isStillGranted = ProjectPlugin::queryUnder(Plugin::query())
            ->where('plugin_id', $run->plugin_id)
            ->where('project_id', $run->project_id)
            ->where('checkout_id', $run->checkout_id)
            ->where('grant_revision', $run->grant_revision)
            ->where('state', ProjectPluginState::On)
            ->exists();

        $isInProject = $this->working->projectOf($actorId)->select($run->project_id)->isDefined();
        $isInCheckout = $isInProject && $this->working->checkoutOf($actorId)->select($run->checkout_id)->isDefined();

        return $run->actor_id === $actorId && $isStillGranted && $isInCheckout;
    }
}
