<?php

declare(strict_types=1);

namespace App\Profiles\Dtos;

use App\Profiles\Data\ProfileSettingsData;
use Spatie\LaravelData\Dto;

final class SaveProfileSettingsInput extends Dto
{
    public function __construct(public readonly ProfileSettingsVersion $version, public readonly ProfileSettingsData $settings) {}
}
