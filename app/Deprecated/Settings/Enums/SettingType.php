<?php

declare(strict_types=1);

namespace App\Deprecated\Settings\Enums;

/**
 * The type of value a setting holds.
 *
 * @deprecated
 */
enum SettingType: string
{
    case String = 'string';
    case Boolean = 'boolean';
    case Integer = 'integer';
    case Decimal = 'decimal';
    case Choice = 'choice';
}
