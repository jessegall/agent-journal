<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Models\User;
use Domain\Plugins\Enums\ProjectPluginState;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Models\ProjectPlugin;

/**
 * Says who may read a check run and be told its result now, asked again at each read and each delivery: an owner of
 * the journal, or the actor that started it while the plugin is still on for its project under the run's grant and
 * the actor still works in the place the run checked. Anyone else gets nothing of it.
 */
final readonly class ResultRecipients
{
    public function __construct(private WorkingPlaceReader $places) {}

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
            ->forPlace($run->place())
            ->where('grant_revision', $run->grant_revision)
            ->where('state', ProjectPluginState::On)
            ->exists();

        $isInPlace = $this->places->placeOf($actorId)->filter($run->place()->equals(...))->isDefined();

        return $run->actor_id === $actorId && $isStillGranted && $isInPlace;
    }
}
