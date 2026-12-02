<?php

declare(strict_types=1);

namespace App\Projects\Values;

/**
 * One project folder the installation exports: its id, the folder on the machine and where the agent daemon sees it.
 */
final readonly class ProjectExport
{
    public function __construct(
        public string $id,
        public string $hostPath,
        public string $daemonPath,
    ) {}
}
