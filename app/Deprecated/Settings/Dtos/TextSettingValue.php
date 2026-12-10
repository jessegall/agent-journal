<?php

declare(strict_types=1);

namespace App\Deprecated\Settings\Dtos;

use App\Deprecated\Settings\Contracts\SettingValue;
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
