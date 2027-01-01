<?php

declare(strict_types=1);

namespace Domain\Demos\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Demos\Contracts\DemoRunContract;
use Domain\Demos\Enums\DemoFailure;
use Domain\Demos\Enums\DemoState;
use Domain\Demos\Enums\DemoStep;
use Domain\Demos\Enums\DemoStopReason;

/**
 * A demo and its newest run as they are read.
 */
final readonly class DemoRun implements DemoRunContract
{
    /**
     * @param  string  $demoId
     * @param  string  $projectId
     * @param  string  $name
     * @param  string  $slug
     * @param  string  $hostName
     * @param  int  $runNumber
     * @param  DemoState  $state
     * @param  DemoStep  $step
     * @param  Option<DemoStopReason>  $stopReason
     * @param  Option<DemoFailure>  $failure
     * @param  Option<string>  $socketPath
     */
    public function __construct(
        public string $demoId,
        public string $projectId,
        public string $name,
        public string $slug,
        public string $hostName,
        public int $runNumber,
        public DemoState $state,
        public DemoStep $step,
        public Option $stopReason = new None(),
        public Option $failure = new None(),
        public Option $socketPath = new None(),
    ) {}
}
