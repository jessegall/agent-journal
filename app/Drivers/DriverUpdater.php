<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Drivers\Exceptions\DriverLockRefused;
use App\Drivers\Exceptions\LockedFileMismatch;
use App\Engine\Docker\Exceptions\ImageBuildFailed;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\DriverImageVersion;
use App\Engine\Drivers\DriverReleaseLog;
use App\Engine\Drivers\Dto\DriverLock;
use App\Engine\Sessions\DriverImageResolver;
use App\Engine\Settings\Contracts\Settings;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;

/**
 * Keeps every driver on its newest release: it finds the release, waits until nobody withdrew it, builds its image beside
 * the one in use, and has agents start on it once the driver runs in there. A release that does not work is left out.
 */
final readonly class DriverUpdater
{
    public function __construct(
        private AccountProviderRegistry $providers,
        private AgentImageLockReader $locks,
        private DriverReleaseFinder $finder,
        private DriverReleaseLog $releases,
        private DriverImageResolver $images,
        private AgentImageBuilder $builder,
        private DriverImageVersion $versions,
        private Settings $settings,
    ) {}

    /**
     * Updates each driver, unless a user keeps the releases that ship with the journal. What fails for one, such as a
     * registry that does not answer, is reported and tried again the next time.
     */
    public function update(): void
    {
        if (! $this->settings->isOn(DriverReleaseLog::SWITCH)) {
            return;
        }

        foreach ($this->providers->all() as $provider) {
            try {
                $this->updateDriver($provider);
            } catch (ConnectionException|RequestException|DriverLockRefused $failure) {
                report($failure);
            }
        }

        $this->releases->deleteOld();
    }

    /**
     * Keeps the newest release of the provider's driver when it is new, and tries it once it waited long enough.
     */
    private function updateDriver(AccountProvider $provider): void
    {
        $driver = $provider->key();
        $current = $this->locks->lockOf($provider);
        $newest = $this->finder->newest($current->package);

        if (! version_compare($newest->version, $current->version, '>')) {
            return;
        }

        if (! $this->releases->has($driver, $newest->version)) {
            $this->releases->keep($driver, $this->finder->lockOf($newest, "journal-{$driver}"));
        }

        foreach ($this->releases->ready($driver, $newest->version) as $lock) {
            $this->try($provider, $lock);
        }
    }

    /**
     * Builds the image of the release and has the driver's agents start on it when the driver runs in there.
     */
    private function try(AccountProvider $provider, DriverLock $lock): void
    {
        $driver = $provider->key();

        try {
            $image = $this->images->describedBy($this->builder->withLock($lock))->providerReceipt($provider);
        } catch (ImageBuildFailed|LockedFileMismatch $failure) {
            report($failure);

            $this->releases->refuse($driver, $lock->version, $failure->getMessage());

            return;
        }

        if ($this->versions->hasVersion($provider, $image, $lock->version)) {
            $this->releases->use($driver, $lock->version, $this->versions->modelsIn($provider, $image));

            return;
        }

        $failure = DriverLockRefused::doesNotRun($lock->package, $lock->version);

        report($failure);

        $this->releases->refuse($driver, $lock->version, $failure->getMessage());
    }
}
