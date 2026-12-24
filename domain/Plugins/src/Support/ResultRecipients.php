<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\JournalOwners;
use Domain\Plugins\Enums\ProjectPluginState;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Models\PluginReview;
use Domain\Plugins\Models\ProjectPlugin;

/**
 * Says who may read a check run and be told its result now, asked again at each read and each delivery: an owner of
 * the journal, the actor that started it while the plugin is still on for its project under the run's grant and the
 * actor still works in the folder the run checked, or the agent of a review of it while that is approved. Anyone else
 * gets nothing of it.
 */
final readonly class ResultRecipients
{
    public function __construct(
        private WorkingFolderReader $workingFolders,
        private ActorResolver $actors,
        private JournalOwners $owners,
    ) {}

    /**
     * Whether the actor may read the run and its findings now.
     */
    public function mayRead(string $actorId, PluginCheckRun $run): bool
    {
        $isOwner = $this->actors->findActor($actorId)->filter($this->owners->includes(...))->isDefined();

        return $isOwner
            || $this->isStarterWithAccess($actorId, $run)
            || self::isReviewer($actorId, $run);
    }

    /**
     * Whether the actor started the run and still has the access it was started with.
     */
    private function isStarterWithAccess(string $actorId, PluginCheckRun $run): bool
    {
        $isStillGranted = ProjectPlugin::queryUnder(Plugin::query())
            ->where('plugin_id', $run->plugin_id)
            ->forWorkingFolder($run->workingFolder())
            ->where('grant_revision', $run->grant_revision)
            ->where('state', ProjectPluginState::On)
            ->exists();

        $isInWorkingFolder = $this->workingFolders->workingFolderOf($actorId)
            ->filter($run->workingFolder()->equals(...))
            ->isDefined();

        return $run->actor_id === $actorId && $isStillGranted && $isInWorkingFolder;
    }

    /**
     * Whether the actor is the agent of a review of the run that still may read it.
     */
    private static function isReviewer(string $actorId, PluginCheckRun $run): bool
    {
        return $run->root->reviews()
            ->newestOfRun($run->id)
            ->openTo($actorId)
            ->option()
            ->filter(static fn (PluginReview $review): bool => $review->isReadable())
            ->isDefined();
    }
}
