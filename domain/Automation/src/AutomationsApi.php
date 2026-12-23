<?php

declare(strict_types=1);

namespace Domain\Automation;

use App\Engine\Domains\Concerns\AccessesResources;
use App\Engine\Domains\Contracts\DomainApi;
use App\Engine\Domains\ModelQuery;
use Domain\Automation\Contracts\Action;
use Domain\Automation\Contracts\AutomationRunContract;
use Domain\Automation\Contracts\ConfiguresAction;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Resources\AutomationResource;
use Domain\Automation\Support\ActionRegistry;
use Domain\Automation\Support\TriggerRegistry;
use Override;

/**
 * The reads of the automations and their runs for other domains.
 */
final readonly class AutomationsApi implements Contracts\AutomationsApi, DomainApi
{
    /**
     * @use AccessesResources<Automation, AutomationResource, AutomationFilters>
     */
    use AccessesResources;

    public function __construct(private ActionRegistry $registry, private TriggerRegistry $triggers) {}

    #[Override]
    public function eventTriggers(): array
    {
        return $this->triggers->labels();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function runsOfIds(array $runIds): array
    {
        return AutomationRun::query()
            ->findMany($runIds)
            ->keyBy('id')
            ->map(static fn (AutomationRun $run): AutomationRunContract => $run->asResource())
            ->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function actions(): array
    {
        return array_map(static fn (Action $action) => $action->describe(), $this->registry->all());
    }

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
