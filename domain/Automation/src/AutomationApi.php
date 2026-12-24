<?php

declare(strict_types=1);

namespace Domain\Automation;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Concerns\AccessesResources;
use App\Engine\Domains\Contracts\DomainApi;
use App\Engine\Domains\ModelQuery;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Automation\Commands\ResumeAutomationRun\ResumeAutomationRunCommand;
use Domain\Automation\Contracts\Action;
use Domain\Automation\Contracts\AutomationRunContract;
use Domain\Automation\Contracts\ConfiguresAction;
use Domain\Automation\Data\ReachReview;
use Domain\Automation\Enums\ReachDecision;
use Domain\Automation\Enums\RunStatus;
use Domain\Automation\Http\Support\CheckDisplay;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Policies\AutomationPolicy;
use Domain\Automation\Resources\AutomationResource;
use Domain\Automation\Support\ActionRegistry;
use Domain\Automation\Support\AutomationAccess;
use Domain\Automation\Support\CheckRunners;
use Domain\Automation\Support\PlaceAccessRegistry;
use Domain\Automation\Support\TriggerRegistry;
use Override;

/**
 * The reads of the automations and their runs for other domains.
 */
final readonly class AutomationApi implements Contracts\AutomationApi, DomainApi
{
    /**
     * @use AccessesResources<Automation, AutomationResource, AutomationFilters>
     */
    use AccessesResources;

    public function __construct(
        private ActionRegistry $registry,
        private AutomationPolicy $policy,
        private AutomationAccess $access,
        private PlaceAccessRegistry $places,
        private TriggerRegistry $triggers,
        private CommandBus $commands,
        private CheckDisplay $checks,
        private CheckRunners $checkRunners,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function checksFor(Actor $viewer, array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $results = [];

        foreach ($this->records()->whereKey($ids)->get() as $automation) {
            foreach ($this->checks->of($viewer, $automation) as $result) {
                $results[$automation->id] = $result;
            }
        }

        return $results;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function checkTargets(Actor $viewer, RecordReference $home): array
    {
        return $this->checkRunners->choices($viewer, $home);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resumeRun(string $runId, int $version, RunOrigin $origin): void
    {
        $this->commands->dispatch(new ResumeAutomationRunCommand($runId, $version, $origin));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function runIsWaiting(string $runId, int $version): bool
    {
        return AutomationRun::findById($runId)->filter(
            static fn (AutomationRun $run): bool => $run->status->is(RunStatus::Waiting) && $run->version === $version,
        )->isDefined();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function eventTriggers(): array
    {
        return $this->triggers->labels();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function runsOfIds(Actor $viewer, array $runIds): array
    {
        return AutomationRun::query()
            ->withAutomation()
            ->findMany($runIds)
            ->filter($this->mayReadRun($viewer, ?))
            ->keyBy('id')
            ->map(static fn (AutomationRun $run): AutomationRunContract => $run->asResource())
            ->all();
    }

    /** Whether the viewer may see an automation and the places involved in this run. */
    private function mayReadRun(Actor $viewer, AutomationRun $run): bool
    {
        return $this->policy->view($viewer, $run->automation)
            && $run->automation->reach()->isReadableBy($viewer, $this->places)
            && $run->reachIsReadableBy($viewer, $this->places);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function actions(): array
    {
        return array_map(static fn (Action $action) => $action->describe(), $this->registry->all());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function actionFields(): array
    {
        $fields = [];

        foreach ($this->registry->all() as $key => $action) {
            if ($action instanceof ConfiguresAction) {
                $fields[$key] = [
                    'fields' => $action->fields(),
                    'required' => array_keys(array_filter($action->inputFields())),
                ];
            }
        }

        return $fields;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reviewsFor(Actor $viewer, array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $blocked = $this->records()->whereKey($ids)
            ->whereIn('decision', [ReachDecision::Pending, ReachDecision::Declined]);

        $reviews = [];

        foreach ($blocked->get() as $automation) {
            if ($this->policy->view($viewer, $automation)) {
                $reviews[$automation->id] = new ReachReview(
                    $this->access->mayApprove($viewer, $automation),
                    $this->access->mayDecline($viewer, $automation),
                );
            }
        }

        return $reviews;
    }

    /**
     * Every automation.
     *
     * @return ModelQuery<Automation>
     */
    private function records(): ModelQuery
    {
        return Automation::query();
    }

    /**
     * {@inheritDoc}
     */
    private function unfiltered(): AutomationFilters
    {
        return AutomationFilters::all();
    }
}
