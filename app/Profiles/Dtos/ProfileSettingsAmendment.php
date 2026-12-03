<?php

declare(strict_types=1);

namespace App\Profiles\Dtos;

use App\Profiles\Data\ProfileKey;
use App\Profiles\Data\ProfileSettingsData;
use App\Profiles\Data\ProfileSnapshot;

final readonly class ProfileSettingsAmendment
{
    public function __construct(
        public ProfileKey $profile,
        public int $expectedRevision,
        public ProfileSettingsData $settings,
    ) {}

    public function definition(ProfileSnapshot $active): ProfileDefinition
    {
        $authorization = clone ($active->authorization, ['grants' => $this->settings->grants]);

        return new ProfileDefinition(
            $active->key, $this->settings->label, $active->base, $active->instructions, $active->preferredTier,
            $active->start, $authorization, $this->settings->description, $this->settings->defaults,
        );
    }
}
