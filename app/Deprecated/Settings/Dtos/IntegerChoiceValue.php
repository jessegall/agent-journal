<?php

declare(strict_types=1);

namespace App\Deprecated\Settings\Dtos;

use App\Deprecated\Settings\Contracts\SettingValue;
use Spatie\LaravelData\Dto;

/**
 * The chosen option of a choice setting whose options are whole numbers.
 *
 * @deprecated
 */
final class IntegerChoiceValue extends Dto implements SettingValue
{
    public function __construct(public readonly int $key) {}
}
