<?php

declare(strict_types=1);

namespace App\Deprecated\Processes;

use Illuminate\Contracts\Config\Repository;

/**
 * Whether this host runs admitted command lines under the supervisor: off unless processes.runner is switched on.
 *
 * @deprecated
 */
final readonly class RunnerCapability
{
    public function __construct(private Repository $config) {}

    public function isOn(): bool
    {
        return $this->config->get('journal.processes.runner') === true;
    }
}
