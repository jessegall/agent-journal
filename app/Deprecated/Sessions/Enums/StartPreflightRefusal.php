<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Enums;

use App\Deprecated\Sessions\StartRemedy;
use App\Deprecated\Sessions\Enums\StartRemedyType;

/**
 * Why a proposed driver, driver type and placement cannot start, in the words Home and the CLI both show.
 *
 * @deprecated
 */
enum StartPreflightRefusal: string
{
    case DriverNotContainable = 'driver-not-containable';
    case NoHost = 'no-host';

    public function label(): string
    {
        return match ($this) {
            self::DriverNotContainable => 'This driver cannot run in a container.',
            self::NoHost => 'No connected host runs agents in this place.',
        };
    }

    /**
     * The public explanation of this refusal, as the start dialog shows it.
     */
    public function explanation(): string
    {
        return match ($this) {
            self::DriverNotContainable => 'This driver cannot run with the required protection here.',
            self::NoHost => 'No connected host serves this environment.',
        };
    }

    public function remedy(): StartRemedy
    {
        return match ($this) {
            self::DriverNotContainable => StartRemedy::forEveryone(
                StartRemedyType::ChooseDriver,
                'Choose a supported driver',
            ),
            self::NoHost => StartRemedy::forOperators(StartRemedyType::ConnectHost, 'Connect a host'),
        };
    }
}
