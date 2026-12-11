<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

use App\Engine\Drivers\Data\DriverMarkData;

/**
 * How every Claude driver is shown: its name and Claude's product mark.
 */
final class ClaudeMark
{
    /**
     * The mark every Claude driver shows.
     */
    public static function data(): DriverMarkData
    {
        return DriverMarkData::inOwnColours('Claude', '/images/drivers/claude-code.svg');
    }
}
