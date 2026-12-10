<?php

declare(strict_types=1);

namespace App\Settings\Dtos;

use App\Settings\Contracts\SettingValue;
use Spatie\LaravelData\Dto;

/**
 * A yes-or-no setting switched on or off.
 *
 * @deprecated
 */
final class BooleanSettingValue extends Dto implements SettingValue
{
    public function __construct(public readonly bool $isEnabled) {}
}
