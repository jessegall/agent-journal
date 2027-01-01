<?php

declare(strict_types=1);

namespace Domain\Demos\Events;

use Domain\Demos\Enums\DemoState;
use Domain\Demos\Enums\DemoStep;

/**
 * The state, step or run number of a demo changed.
 */
final readonly class DemoRunChanged implements DemoEvent
{
    public function __construct(
        public string $demoId,
        public string $projectId,
        public int $runNumber,
        public DemoState $state,
        public DemoStep $step,
    ) {}
}
