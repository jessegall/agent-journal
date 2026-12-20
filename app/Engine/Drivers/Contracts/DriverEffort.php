<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Contracts;

use BackedEnum;

/**
 * How hard a provider's model thinks, such as high: each provider's efforts are an enum implementing it.
 */
interface DriverEffort extends BackedEnum
{
    /**
     * The value the effort is stored and passed under.
     */
    public function key(): string;

    /**
     * What the effort is called on a screen.
     */
    public function label(): string;
}
