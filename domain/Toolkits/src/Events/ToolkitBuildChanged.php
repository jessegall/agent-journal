<?php

declare(strict_types=1);

namespace Domain\Toolkits\Events;

use App\Engine\Drivers\Contracts\StartPreparationEvent;
use Domain\Toolkits\Enums\BuildStatus;

/**
 * A build was queued, claimed, checked, moved on or finished, at its version and status.
 */
final readonly class ToolkitBuildChanged implements StartPreparationEvent, ToolkitBuildEvent
{
    public function __construct(public string $buildId, public int $version, public BuildStatus $status) {}
}
