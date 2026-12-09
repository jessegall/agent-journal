<?php

declare(strict_types=1);

namespace Domain\Profiles\Support;

use App\Access\BuiltInAuthorizationCatalogue;
use App\Access\Contracts\PolicyCatalogue;
use App\Access\Data\PolicyGrant;
use App\Drivers\Contracts\ContainerDriver;
use App\Drivers\DriverService;
use App\Sessions\Data\ProfileDriverDefault;
use App\Sessions\Data\ProfileSnapshot;
use Domain\Profiles\Data\ProfileSettingsData;
use Domain\Profiles\Exceptions\ProfileDraftRefused;

final readonly class ProfileSettingsService
{
    public function __construct(
        private DriverService $drivers,
        private PolicyCatalogue $policies,
    ) {}

    /**
     * Refuses settings whose driver, driver defaults or grants the active snapshot does not offer.
     *
     * @throws ProfileDraftRefused
     */
    public function assertOffered(ProfileSettingsData $settings, ProfileSnapshot $active): void
    {
        $this->assertDriverAndGrantsOffered($settings, $active);
    }

    /**
     * The grants a profile may hold: the built-in ones of its base and the ones it holds already.
     *
     * @return list<PolicyGrant>
     */
    public function grantChoices(ProfileSnapshot $active): array
    {
        $choices = BuiltInAuthorizationCatalogue::for($active->base, $this->policies->grantable())->grants;

        foreach ($active->authorization->grants as $grant) {
            if (! $this->hasGrant($choices, $grant)) {
                $choices[] = $grant;
            }
        }

        return $choices;
    }

    private function assertDriverAndGrantsOffered(ProfileSettingsData $settings, ProfileSnapshot $active): void
    {
        $preferredDriver = $settings->preferredDriver?->driver;

        if ($preferredDriver !== null) {
            $this->drivers->containerDriver($preferredDriver);
        }

        $offered = $this->grantChoices($active);

        foreach ($settings->grants as $grant) {
            if (! $this->hasGrant($offered, $grant)) {
                throw ProfileDraftRefused::settingsChanged();
            }
        }

        foreach ($settings->defaults->drivers as $defaults) {
            $driver = $this->drivers->containerDriver($defaults->driver);

            if ($this->hasUnsupportedDriverDefaults($defaults, $driver)) {
                throw ProfileDraftRefused::invalidDriverDefaults($driver->label());
            }
        }
    }

    /** @param list<PolicyGrant> $offered */
    private function hasGrant(array $offered, PolicyGrant $grant): bool
    {
        return array_any($offered, fn (PolicyGrant $choice) => $choice->isFor($grant->policy, $grant->access));
    }

    private function hasUnsupportedDriverDefaults(
        ProfileDriverDefault $defaults,
        ContainerDriver $driver,
    ): bool {
        return ($defaults->model !== null && ! in_array($defaults->model, $driver->models(), true))
            || ($defaults->effort !== null && ! in_array($defaults->effort, $driver->efforts(), true));
    }
}
