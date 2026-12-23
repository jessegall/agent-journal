<?php

declare(strict_types=1);

namespace Domain\Automation\Contracts;

use App\Engine\Domains\Contracts\ResourceApi;
use Domain\Automation;
use Domain\Automation\AutomationFilters;
use Domain\Automation\Data\ActionDescriptionData;
use Illuminate\Container\Attributes\Bind;

/**
 * The automations and their runs as other domains look them up.
 *
 * @extends ResourceApi<AutomationContract, AutomationFilters>
 */
#[Bind(Automation\AutomationsApi::class)]
interface AutomationsApi extends ResourceApi
{
    /**
     * The newest runs of each of the automations, by its id; one that never ran has none.
     *
     * @param  list<string>  $automationIds
     * @param  int  $most  how many runs of each at most
     * @return array<string, list<AutomationRunContract>>
     */
    public function newestRunsOf(array $automationIds, int $most): array;

    /**
     * The runs with the ids, by their id; one that is gone is left out.
     *
     * @param  list<string>  $runIds
     * @return array<string, AutomationRunContract>
     */
    public function runsOfIds(array $runIds): array;

    /**
     * Every action an automation can do, by its key.
     *
     * @return array<string, ActionDescriptionData>
     */
    public function actions(): array;
}
