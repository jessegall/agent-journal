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

    /**
     * The labels of the event triggers supplied by enabled domains, by key.
     *
     * @return array<string, string>
     */
    public function eventTriggers(): array;
}
