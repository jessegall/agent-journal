<?php

declare(strict_types=1);

namespace App\Drivers\Codex;

use App\Engine\Drivers\Data\DriverMarkData;

/**
 * How every Codex driver is shown: its name and Codex's product mark.
 */
final class CodexMark
{
    /**
     * The mark every Codex driver shows.
     */
    public static function data(): DriverMarkData
    {
        return DriverMarkData::inTextColour('Codex', '/images/drivers/codex.svg');
    }
}
