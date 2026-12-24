<?php

declare(strict_types=1);

namespace Domain\Automation\Contracts;

use App\Engine\Domains\Contracts\ResourceApi;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Automation;
use Domain\Automation\AutomationFilters;
use Domain\Automation\Dto\ServiceAllowance;
use Illuminate\Container\Attributes\Bind;

/**
 * The automations and their runs as other domains look them up.
 *
 * @extends ResourceApi<AutomationContract, AutomationFilters>
 */
#[Bind(Automation\AutomationApi::class)]
interface AutomationApi extends ResourceApi
{
    /**
     * Continues a pending action from the live turn of its assigned actor.
     */
    public function resumeRun(string $runId, int $version, RunOrigin $origin): void;

    /**
     * Whether the same attempt is still waiting for its work.
     */
    public function runIsWaiting(string $runId, int $version): bool;

    /**
     * The integrations whose changes are all allowed for what the agent works on now: only while everything its turn is
     * about comes from automations that allow them.
     *
     * @param  string  $actorId
     * @return list<ServiceAllowance>
     */
    public function allowancesOf(string $actorId): array;
}
