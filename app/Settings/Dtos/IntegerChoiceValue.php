<?php

declare(strict_types=1);

namespace App\Settings\Dtos;

use App\Settings\Contracts\SettingValue;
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
