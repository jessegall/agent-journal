<?php

declare(strict_types=1);

namespace Domain\Machines\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * A system the program of a machine is built for.
 */
enum ProgramSystem: string
{
    use ComparesSelf;

    case MacArm = 'mac-arm';
    case MacIntel = 'mac-intel';
    case LinuxArm = 'linux-arm';
    case LinuxIntel = 'linux-intel';
}
