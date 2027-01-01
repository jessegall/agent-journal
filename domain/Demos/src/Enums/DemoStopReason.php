<?php

declare(strict_types=1);

namespace Domain\Demos\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Why a demo was stopped.
 */
enum DemoStopReason: string
{
    use ComparesSelf;

    case Quiet = 'quiet';
    case MaximumTime = 'maximum_time';
    case ByHand = 'by_hand';
    case LowMemory = 'low_memory';
    case DockerDisabled = 'docker_disabled';
}
