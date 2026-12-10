<?php

declare(strict_types=1);

namespace Domain\Profiles\Dtos;

use App\Deprecated\Sessions\Data\ProfileSnapshot;
use App\Deprecated\Sessions\Data\ProfileStartPolicy;
use App\Deprecated\Sessions\Support\StartProfileKey;
use Domain\Profiles\Data\ProfileSettingsData;
use Spatie\LaravelData\Dto;

/**
 * @deprecated
 */
final class ProfileSettingsAmendment extends Dto
{
    public function __construct(
        public readonly StartProfileKey $profile,
        public readonly int $expectedRevision,
        public readonly ProfileSettingsData $settings,
    ) {}

    public function definition(ProfileSnapshot $active): ProfileDefinition
    {
        $start = $this->startPolicyOver($active);

        return ProfileDefinition::from([
            'key' => $active->key,
            'label' => $this->settings->label,
            'content' => [
                'instructions' => $active->instructions,
                'preferredTier' => $this->settings->preferredTier ?? $active->preferredTier,
                'start' => $start,
                'authorization' => $active->authorization,
                'driverDefaults' => $this->settings->defaults,
            ],
            'description' => $this->settings->description,
        ]);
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
