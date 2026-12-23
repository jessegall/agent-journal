<?php

declare(strict_types=1);

namespace Domain\Chat\Http;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Http\Moments\Contracts\RecordMoments;
use Domain\Automation\AutomationDomain;
use Domain\Automation\Contracts\AutomationsApi;
use Domain\Automation\Models\AutomationRun;
use Domain\Chat\Data\AutomationRunMomentData;
use Domain\Chat\Data\ChatAutomationRunData;
use Override;

/**
 * The runs of the automations of a chat, each as one quiet line of its conversation.
 */
#[RequiresOptionalDomain(AutomationDomain::class)]
final readonly class AutomationRunMoments implements RecordMoments
{
    public function __construct(
        private AutomationsApi $automations,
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
        $runs = $this->automations->runsOfIds($viewer, $recordIds);
        $automationIds = array_values(array_unique(array_column($runs, 'automationId')));
        $automations = $this->automations->findManyById($automationIds);
        $actions = $this->automations->actions();
        $moments = [];

        foreach ($runs as $id => $run) {
            $automation = $automations->get($run->automationId);

            if ($automation === null) {
                continue;
            }

            $doneLabel = $actions[$automation->action->key]->doneLabel ?? $run->status->label();

            $moments[$id] = AutomationRunMomentData::of($automation, ChatAutomationRunData::ofRun($run, $doneLabel));
        }

        return $moments;
    }
}
