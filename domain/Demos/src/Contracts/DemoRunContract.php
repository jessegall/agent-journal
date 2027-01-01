<?php

declare(strict_types=1);

namespace Domain\Demos\Contracts;

use App\Engine\Options\Option;
use Domain\Demos\Enums\DemoFailure;
use Domain\Demos\Enums\DemoState;
use Domain\Demos\Enums\DemoStep;
use Domain\Demos\Enums\DemoStopReason;

/**
 * A demo and its newest run, as what serves it to a browser reads them.
 */
interface DemoRunContract
{
    public string $demoId { get; }

    public string $projectId { get; }

    public string $name { get; }

    /**
     * The name in the Journal's own addresses, such as /demos/weekend-shop.
     */
    public string $slug { get; }

    /**
     * The first label of the demo's own address, such as weekend-shop-k3f9; never used again.
     */
    public string $hostName { get; }

    /**
     * Counts the starts; a cookie or result of an earlier number no longer holds.
     */
    public int $runNumber { get; }

    public DemoState $state { get; }

    public DemoStep $step { get; }

    /**
     * @var Option<DemoStopReason>
     */
    public Option $stopReason { get; }

    /**
     * @var Option<DemoFailure>
     */
    public Option $failure { get; }

    /**
     * The HTTP socket of the running app; none unless the run is running or idle.
     *
     * @var Option<string>
     */
    public Option $socketPath { get; }
}
