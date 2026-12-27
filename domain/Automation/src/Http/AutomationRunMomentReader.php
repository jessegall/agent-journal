<?php

declare(strict_types=1);

namespace Domain\Automation\Http;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Automation\Data\AutomationRunMomentData;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Policies\AutomationPolicy;
use Domain\Automation\Support\ActionRegistry;
use Domain\Automation\Support\AutomationAccess;
use Domain\Automation\Support\PlaceAccessRegistry;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\RecordMoments;
use Override;

/**
 * The runs of the automations of a chat, each as one quiet line of its conversation.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class AutomationRunMomentReader implements RecordMoments
{
    public function __construct(
        private AutomationPolicy $policy,
        private AutomationAccess $access,
        private PlaceAccessRegistry $places,
        private ActionRegistry $actions,
        private CurrentActor $current,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function model(): string
    {
        return AutomationRun::class;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function momentsOf(array $recordIds): array
    {
        $viewer = $this->current->actor();
        $runs = AutomationRun::query()->withAutomation()->findMany($recordIds)->filter($this->mayRead($viewer, ?));
        $actions = $this->actions->descriptions();
        $moments = [];

        foreach ($runs as $run) {
            $actionKey = $run->automation->action->key;
            $doneLabel = $actions[$actionKey]->doneLabel ?? $run->status->label();

            $moments[$run->id] = AutomationRunMomentData::of($run, $doneLabel);
        }

        return $moments;
    }

    /**
     * Whether the viewer may see the automation of the run and the places it worked in.
     */
    private function mayRead(Actor $viewer, AutomationRun $run): bool
    {
        $automation = $run->automation;

        return $this->policy->view($viewer, $automation)
            && $this->access->mayReadReach($viewer, $automation->reach())
            && $run->reachIsReadableBy($viewer, $this->places);
    }
}
