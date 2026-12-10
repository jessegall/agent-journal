<?php

declare(strict_types=1);

namespace Domain\Profiles\Support;

use App\Deprecated\Drivers\Contracts\ContainerDriver;
use App\Deprecated\Drivers\DriverService;
use App\Deprecated\Sessions\Data\ProfileDriverDefault;
use App\Deprecated\Sessions\Data\ProfileSnapshot;
use Domain\Profiles\Data\ProfileSettingsData;
use Domain\Profiles\Exceptions\ProfileDraftRefused;

/**
 * @deprecated
 */
final readonly class ProfileSettingsService
{
    public function __construct(
        private DriverService $drivers,
    ) {}

    /**
     * Refuses settings whose driver or driver defaults the active snapshot does not offer.
     *
     * @throws ProfileDraftRefused
     */
    public function assertOffered(ProfileSettingsData $settings, ProfileSnapshot $active): void
    {
        $this->assertDriverOffered($settings, $active);
    }

    private function assertDriverOffered(ProfileSettingsData $settings, ProfileSnapshot $active): void
    {
        $preferredDriver = $settings->preferredDriver?->driver;

        if ($preferredDriver !== null) {
            $this->drivers->containerDriver($preferredDriver);
        }

        foreach ($settings->defaults->drivers as $defaults) {
            $driver = $this->drivers->containerDriver($defaults->driver);

            if ($this->hasUnsupportedDriverDefaults($defaults, $driver)) {
                throw ProfileDraftRefused::invalidDriverDefaults($driver->label());
            }
        }
    }

    private function hasUnsupportedDriverDefaults(
        ProfileDriverDefault $defaults,
        ContainerDriver $driver,
    ): bool {
        return ($defaults->model !== null && ! in_array($defaults->model, $driver->models(), true))
            || ($defaults->effort !== null && ! in_array($defaults->effort, $driver->efforts(), true));
    }
}
