<?php

declare(strict_types=1);

namespace App\Drivers\Routines\Actions;

use App\Docker\Dtos\ContainerSummary;
use App\Drivers\Enums\PruneTrigger;

final readonly class PruneContainerCandidate
{
    public function __construct(
        public ContainerSummary $container,
        public PruneTrigger $trigger,
        public int $cutoff,
        public bool $hasVerifiedDaemon,
    ) {}
}
