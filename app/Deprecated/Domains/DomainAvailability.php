<?php

declare(strict_types=1);

namespace App\Deprecated\Domains;

use App\Deprecated\Domains\Bootstrap\Domain\DomainStatus;
use App\Deprecated\Domains\Bootstrap\Domain\DomainSwitchSetting;
use App\Deprecated\Domains\Contracts\DomainAvailability as DomainAvailabilityContract;
use App\Deprecated\Domains\Exceptions\DomainNotFound;
use App\Deprecated\Settings\Contracts\SettingsSnapshot;
use App\Deprecated\Settings\Contracts\SettingsSource;
use App\Deprecated\Settings\Declarations\ToggleGroup;
use App\Deprecated\Settings\DisabledSettingsGroup;
use App\Deprecated\Settings\Exceptions\SettingStorageInvalid;
use App\Deprecated\Settings\Exceptions\SettingsUnavailable;
use App\Deprecated\Settings\Setting\SettingRegistry;
use App\Deprecated\Domains\DomainRegistry;
use App\Deprecated\Domains\DomainEntry;

/**
 * Works out each owner's availability from Core's settings as JournalSettings holds them: a switchable domain is available while its
 * switch is on and every domain it requires is available. It keeps nothing between calls.
 *
 * @deprecated
 */
final readonly class DomainAvailability implements DomainAvailabilityContract
{
    public function __construct(
        private DomainRegistry $domains,
        private DomainSwitchSetting $switches,
        private SettingRegistry $settings,
        private SettingsSource $currentSettings,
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

        $snapshot = $this->currentSettings->snapshot($this->settings->definition(SettingRegistry::CORE));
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

    private function isRequirementAvailable(DomainStatus $required): bool
    {
        return (bool) ($required->isAvailable);
    }
}
