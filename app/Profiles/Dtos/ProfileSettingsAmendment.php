<?php

declare(strict_types=1);

namespace App\Profiles\Dtos;

use App\Profiles\Data\ProfileKey;
use App\Profiles\Data\ProfileSettingsData;
use App\Profiles\Data\ProfileSnapshot;
use App\Profiles\Data\ProfileStartPolicy;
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
        $start = $this->startPolicyOver($active);

        return new ProfileDefinition(
            $active->key,
            $this->settings->label,
            $active->base,
            $active->instructions,
            $this->settings->preferredTier ?? $active->preferredTier,
            $start,
            $authorization,
            $this->settings->description,
            $this->settings->defaults,
        );
    }

    /**
     * The active start policy, with the driver these settings prefer when they name one.
     */
    private function startPolicyOver(ProfileSnapshot $active): ProfileStartPolicy
    {
        if ($this->settings->preferredDriver === null) {
            return $active->start;
        }

        return $active->start->withPreferredDriver($this->settings->preferredDriver->driver);
    }
}
