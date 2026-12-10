<?php

declare(strict_types=1);

namespace App\Deprecated\Settings\Dtos;

use App\Deprecated\Settings\Contracts\SettingValue;
use Spatie\LaravelData\Dto;

/**
 * A whole number for a whole-number setting.
 *
 * @deprecated
 */
final class IntegerSettingValue extends Dto implements SettingValue
{
    public function __construct(public readonly int $number) {}
}
