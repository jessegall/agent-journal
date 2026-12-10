<?php

declare(strict_types=1);

namespace App\Deprecated\Settings\Enums;

/**
 * Where a group that can be switched off is set: on, off, or back to following its default.
 *
 * @deprecated
 */
enum GroupSwitch: string
{
    case On = 'on';
    case Off = 'off';
    case Inherit = 'inherit';
}
