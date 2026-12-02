<?php

declare(strict_types=1);

namespace App\Support\Run;

use App\Processes\Data\CommandReport;

/**
 * How a run the custodian owned ended: what it printed and its own exit code.
 */
final readonly class CustodianEnd
{
    public function __construct(public string $output, public int $exitCode) {}

    public function report(): CommandReport
    {
        return CommandReport::ending($this->exitCode)->output($this->output);
    }
}
