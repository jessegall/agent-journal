<?php

declare(strict_types=1);

namespace App\Settings\Dtos;

use App\Settings\Contracts\SettingValue;
use Spatie\LaravelData\Dto;

/**
 * Text for a text setting.
 *
 * @deprecated
 */
final class TextSettingValue extends Dto implements SettingValue
{
    public function __construct(public readonly string $text) {}
}
