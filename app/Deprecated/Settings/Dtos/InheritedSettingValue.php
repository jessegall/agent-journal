<?php

declare(strict_types=1);

namespace App\Deprecated\Settings\Dtos;

use App\Deprecated\Settings\Contracts\SettingValue;
use Spatie\LaravelData\Dto;

/**
 * No value of its own: the setting follows its default again.
 *
 * @deprecated
 */
final class InheritedSettingValue extends Dto implements SettingValue {}
