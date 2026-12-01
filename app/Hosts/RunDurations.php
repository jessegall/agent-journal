<?php

declare(strict_types=1);

namespace App\Hosts;

use App\Hosts\Protocol\Payloads\HostContainerRunPayload;
use App\Hosts\Protocol\Payloads\HostContainerRunsPayload;
use App\Hosts\Protocol\Payloads\HostLimitedPlanPayload;

/**
 * How long an instruction's runs may take, which it is answered within after it is claimed: container runs one after
 * another by their own deadlines, a limited plan by its budget.
 */
final readonly class RunDurations
{
    public static function secondsOf(HostContainerRunsPayload|HostLimitedPlanPayload $payload): int
    {
        $milliseconds = $payload instanceof HostContainerRunsPayload
            ? array_sum(array_map(fn (HostContainerRunPayload $run) => $run->deadlineMs, $payload->runs))
            : $payload->budgetMs;

        return (int) ceil($milliseconds / 1000);
    }
}
