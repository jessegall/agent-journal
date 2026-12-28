<?php

declare(strict_types=1);

namespace Domain\Chat\Jobs;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\Job;
use Domain\Chat\Broadcasts\ChatStepShown;
use Domain\Chat\Entries\ChatEntryReader;
use Domain\Chat\Support\ChatInboxReader;
use Domain\Chat\Support\ChatViewerReader;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Sends the line of a step an agent took to the open pages of its chat, when it is new and when it learns a detail.
 */
#[DisplayOnly]
final readonly class ShowChatStep implements Job
{
    /**
     * @param  string  $inboxId
     * @param  string  $markId  the mark of the step
     * @param  string  $actorId  the agent that took it
     */
    public function __construct(public string $inboxId, public string $markId, public string $actorId) {}

    /**
     * Sends the step to the members of its chat but the agent itself; nothing without one, or for a mark that is gone.
     */
    public function handle(
        ChatViewerReader $viewers,
        ChatInboxReader $inboxes,
        ChatEntryReader $entries,
        Dispatcher $events,
    ): void {
        $viewerIds = $viewers->idsOf($this->inboxId, $this->actorId);

        if ($viewerIds === []) {
            return;
        }

        foreach ($inboxes->findById($this->inboxId) as $inbox) {
            foreach ($entries->stepsFor($inbox, $this->markId, $viewerIds) as $step) {
                $events->dispatch(new ChatStepShown($step->viewerIds, $this->inboxId, $step->entry));
            }
        }
    }
}
