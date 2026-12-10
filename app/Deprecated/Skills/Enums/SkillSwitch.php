<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Enums;

/**
 * Whether a skill the owner can switch is on or off.
 *
 * @deprecated
 */
enum SkillSwitch: string
{
    case On = 'on';
    case Off = 'off';
}
