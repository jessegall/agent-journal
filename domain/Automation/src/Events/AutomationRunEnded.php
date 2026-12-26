<?php

declare(strict_types=1);

namespace Domain\Automation\Events;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Automation\Enums\RunStatus;

/**
 * A run of an automation succeeded, failed or was cancelled.
 */
final readonly class AutomationRunEnded implements AutomationEvent
{
    /**
     * @param  string  $automationId
     * @param  string  $place
     * @param  string  $runId
     * @param  RunStatus  $status
     * @param  int  $version
     * @param  Option<string>  $receipt
     * @param  list<string>  $waitingActorIds
     */
    public function __construct(
        public string $automationId,
        public string $place,
        public string $runId,
        public RunStatus $status,
        public int $version = 1,
        public Option $receipt = new None(),
        public array $waitingActorIds = [],
    ) {}
}
