<?php

declare(strict_types=1);

namespace Domain\Toolkits\Events;

use App\Engine\Bus\Contracts\BusMessage;
use Domain\Toolkits\Enums\BuildStatus;

/**
 * Something happened to a build of a profile's programs.
 */
interface ToolkitBuildEvent extends BusMessage
{
    /**
     * The id of the build the event is about.
     */
    public string $buildId { get; }

    /**
     * The build's version after the event.
     */
    public int $version { get; }

    /**
     * The build's status after the event.
     */
    public BuildStatus $status { get; }
}
