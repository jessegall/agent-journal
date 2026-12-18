<?php

declare(strict_types=1);

namespace Domain\Toolkits\Events;

use Domain\Toolkits\Enums\BuildStatus;

/**
 * The worker finished one install step of a build, which goes on.
 */
final readonly class ToolkitBuildStepFinished implements ToolkitBuildEvent
{
    public function __construct(public string $buildId, public int $version, public BuildStatus $status) {}
}
