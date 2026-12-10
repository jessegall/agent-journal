<?php

declare(strict_types=1);

namespace App\Deprecated\Settings\Enums;

/**
 * What a settings change touched: one setting, or a group's switch.
 *
 * @deprecated
 */
enum SettingTarget: string
{
    case Setting = 'setting';
    case Group = 'group';
}
