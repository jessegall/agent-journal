<?php

declare(strict_types=1);

namespace App\Domains;

use App\Domains\Bootstrap\Domain\DomainStatus;
use App\Domains\Bootstrap\Domain\DomainSwitchSetting;
use App\Domains\Contracts\DomainAvailability as DomainAvailabilityContract;
use App\Domains\Exceptions\DomainNotFound;
use App\Http\Pages\Resolvers\CurrentSettingsResolver;
use App\Settings\Contracts\SettingsSnapshot;
use App\Settings\Declarations\ToggleGroup;
use App\Settings\DisabledSettingsGroup;
use App\Settings\Exceptions\SettingStorageInvalid;
use App\Settings\Exceptions\SettingsUnavailable;
use App\Settings\Setting\SettingRegistry;

/**
 * Works out each owner's availability from one read of Core's settings: a switchable domain is available while its
 * switch is on and every domain it requires is available. It keeps nothing between calls.
 */
final readonly class DomainAvailability implements DomainAvailabilityContract
{
    public function __construct(
        private DomainRegistry $domains,
        private DomainSwitchSetting $switches,
        private SettingRegistry $settings,
        private CurrentSettingsResolver $currentSettings,
    ) {}

    /**
     * @throws DomainNotFound
     * @throws SettingStorageInvalid
     * @throws SettingsUnavailable
     */
    public function isEnabled(string $owner): bool
    {
        return $this->status($owner)->isAvailable;
    }

    /**
     * The owner's switch and its availability, read from one Core snapshot for the whole walk of its requirements.
     *
     * @throws DomainNotFound
     * @throws SettingStorageInvalid
     * @throws SettingsUnavailable
     */
    public function status(string $owner): DomainStatus
    {
        if ($owner === SettingRegistry::CORE) {
            return new DomainStatus($owner, true, true, []);
        }

        $snapshot = $this->currentSettings->resolve()->snapshot($this->settings->definition(SettingRegistry::CORE));
        $domain = $this->domains->get($owner);

        return $this->statusIn(
            $snapshot,
            $domain,
        );
    }

    private function statusIn(SettingsSnapshot $snapshot, DomainEntry $domain): DomainStatus
    {
        $switchedOn = $this->switches->of($domain->name)
            ->map(fn (ToggleGroup $switch) => ! $snapshot->group($switch) instanceof DisabledSettingsGroup)
            ->getOrElse(true);

        $unavailable = [];

        foreach ($domain->requires as $requiredClass) {
            $required = $this->statusIn($snapshot, $this->domains->get(DomainEntry::nameOf($requiredClass)));

            if (! $this->isRequirementAvailable($required)) {
                $unavailable[] = $required->owner;
            }
        }

        return new DomainStatus($domain->name, $switchedOn, $switchedOn && $unavailable === [], $unavailable);
    }

    private function isRequirementAvailable(\App\Domains\Bootstrap\Domain\DomainStatus $required): bool
    {
        return (bool) ($required->isAvailable);
    }
}
