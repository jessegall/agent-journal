<?php

declare(strict_types=1);

namespace Domain\Profiles\Dtos;

use Domain\Profiles\Data\ProfileSettingsData;
use Spatie\LaravelData\Dto;

/**
 * @deprecated
 */
final class SaveProfileSettingsInput extends Dto
{
    public function __construct(public readonly ProfileSettingsVersion $version, public readonly ProfileSettingsData $settings) {}
}
