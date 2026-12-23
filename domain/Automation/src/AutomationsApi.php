<?php

declare(strict_types=1);

namespace Domain\Automation;

use App\Engine\Domains\Concerns\AccessesResources;
use App\Engine\Domains\Contracts\DomainApi;
use App\Engine\Domains\ModelQuery;
use Domain\Automation\Contracts\Action;
use Domain\Automation\Contracts\AutomationRunContract;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Resources\AutomationResource;
use Domain\Automation\Support\ActionRegistry;
use Illuminate\Database\Eloquent\Relations\HasMany;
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

    public function __construct(private ActionRegistry $registry) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function newestRunsOf(array $automationIds, int $most): array
    {
        $newest = static fn (HasMany $runs): HasMany => $runs->latest('scheduled_at')->limit($most);
        $runs = array_fill_keys($automationIds, []);

        foreach (Automation::query()->with(['runs' => $newest])->findMany($automationIds) as $automation) {
            foreach ($automation->runs as $run) {
                $runs[$automation->id][] = $run->asResource();
            }
        }

        return $runs;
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
