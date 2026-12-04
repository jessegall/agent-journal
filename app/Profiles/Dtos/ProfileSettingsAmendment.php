<?php

declare(strict_types=1);

namespace App\Profiles\Dtos;

use App\Profiles\Data\ProfileKey;
use App\Profiles\Data\ProfileSettingsData;
use App\Profiles\Data\ProfileSnapshot;
use Spatie\LaravelData\Dto;

final class ProfileSettingsAmendment extends Dto
{
    public function __construct(
        public readonly ProfileKey $profile,
        public readonly int $expectedRevision,
        public readonly ProfileSettingsData $settings,
    ) {}

    public function definition(ProfileSnapshot $active): ProfileDefinition
    {
        $authorization = $active->authorization->withGrants($this->settings->grants);

        return new ProfileDefinition(
            $active->key,
            $this->settings->label,
            $active->base,
            $active->instructions,
            $this->settings->preferredTier ?? $active->preferredTier,
            $this->settings->preferredDriver === null
                ? $active->start
                : $active->start->withPreferredDriver($this->settings->preferredDriver->driver),
            $authorization,
            $this->settings->description,
            $this->settings->defaults,
        );
    }
}
