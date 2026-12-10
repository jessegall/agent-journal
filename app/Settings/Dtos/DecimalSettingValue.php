<?php

declare(strict_types=1);

namespace App\Settings\Dtos;

use App\Settings\Contracts\SettingValue;
use Spatie\LaravelData\Dto;

/**
 * An exact decimal for a decimal setting.
 *
 * @deprecated
 */
final class DecimalSettingValue extends Dto implements SettingValue
{
    public function __construct(public readonly Decimal $decimal) {}
}
