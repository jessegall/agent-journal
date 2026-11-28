<?php

declare(strict_types=1);

namespace App\Agents\Drivers\Contracts;

/**
 * A listener that continues an agent runtime on a committed fact: a failed run of it is retried for that runtime.
 */
interface AgentRuntimeContinuer
{
    /**
     * The runtime the fact continues; none when the fact has no runtime, so its failure is reported and not retried.
     */
    public function runtimeOf(object $fact): string|null;
}
