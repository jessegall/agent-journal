<?php

declare(strict_types=1);

namespace App\Deprecated\Settings\Dtos;

use App\Deprecated\Settings\Contracts\SettingValue;
use Spatie\LaravelData\Dto;
use App\Deprecated\Settings\Dtos\Decimal;

/**
 * An exact decimal for a decimal setting.
 *
 * @deprecated
 */
final class DecimalSettingValue extends Dto implements SettingValue
{
    public function __construct(public readonly Decimal $decimal) {}
}
