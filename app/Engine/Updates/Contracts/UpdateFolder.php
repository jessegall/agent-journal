<?php

declare(strict_types=1);

namespace App\Engine\Updates\Contracts;

use App\Engine\Options\Option;
use App\Engine\SignIns\Dto\FoundSignIn;
use App\Engine\Updates;
use App\Engine\Updates\Dto\ContainerOrigin;
use App\Engine\Updates\Dto\ContainerUsage;
use App\Engine\Updates\Dto\ExtensionRun;
use App\Engine\Updates\Dto\ReportedContainer;
use App\Engine\Updates\Dto\SecondJournal;
use App\Engine\Updates\Dto\StoppedService;
use App\Engine\Updates\Dto\UpdateStatus;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * The folder the journal shares with the host updater (scripts/updater.sh): the journal writes whether it updates by
 * itself and requests an update there, and reads the status the updater writes.
 */
#[Scoped]
#[Bind(Updates\UpdateFolder::class)]
interface UpdateFolder
{
    /**
     * Writes whether the journal updates by itself, as the setting says now.
     */
    public function writeAutomatic(): void;

    /**
     * Writes whether the updater clears the build cache after each update, as the setting says now.
     */
    public function writeBuildCache(): void;

    /**
     * Writes whether the development stack restarts its services on each change of the code, as the setting says now.
     */
    public function writeHotReload(): void;

    /**
     * Writes whether the host opens the pages on the home network, as the setting says now.
     */
    public function writeNetworkAddress(): void;

    /**
     * The status the updater last wrote; before it wrote one, only the commit the installer wrote down.
     */
    public function status(): UpdateStatus;

    /**
     * The version an install was requested for that the updater has not started on yet; none when none waits.
     *
     * @return Option<string>
     */
    public function requestedExtensionVersion(): Option;

    /**
     * Requests that the updater install the version of an extension the next time it looks; refused while an update
     * runs.
     */
    public function requestExtensionInstall(string $versionId, string $changeId, CarbonImmutable $now): void;

    /**
     * Requests that the updater take the extension away, or its kept data, the next time it looks; refused while an
     * update runs.
     */
    public function requestExtensionRemoval(
        string $extensionId,
        bool $deletesData,
        string $changeId,
        CarbonImmutable $now,
    ): void;

    /**
     * The extension a removal was requested for that the updater has not started on yet; none when none waits.
     *
     * @return Option<string>
     */
    public function requestedExtensionRemoval(): Option;

    /**
     * Asks the updater to stop one change of an extension.
     */
    public function requestExtensionStop(string $changeId): void;

    /**
     * Requests that the updater put the journal back to a bare new installation the next time it looks; refused while an
     * update runs.
     */
    public function requestFactoryReset(CarbonImmutable $now): void;

    /**
     * Requests that the updater install the newest version of the branch the next time it looks; refused while an
     * update runs.
     */
    public function requestUpdate(CarbonImmutable $now): void;

    /**
     * Requests that the updater remove the journal from the machine, and Docker too when chosen while it holds nothing
     * else; refused while an update runs.
     */
    public function requestUninstall(bool $removesDocker, CarbonImmutable $now): void;

    /**
     * Whether Docker holds nothing but this journal and the updater can remove it, as it last wrote.
     */
    public function isDockerAlone(): bool;

    /**
     * Whether an uninstall was requested that the updater has not taken yet.
     */
    public function isUninstalling(): bool;

    /**
     * Every container of the installation as the updater last reported it; none before its first report.
     *
     * @return list<ReportedContainer>
     */
    public function containers(): array;

    /**
     * Whether an install wrote lately that it still builds the service, which it writes until the build ends.
     */
    public function isBuilding(string $service): bool;

    /**
     * Every service that stopped on its own lately as the updater last reported it; none when all run.
     *
     * @return list<StoppedService>
     */
    public function stoppedServices(): array;

    /**
     * What each container uses now, by its name, as the updater last reported it; none for a container it did not
     * report.
     *
     * @return array<string, ContainerUsage>
     */
    public function usages(): array;

    /**
     * What every container on the machine that is not of the journal uses now, as the updater last reported it.
     *
     * @return list<ContainerUsage>
     */
    public function outsideUsages(): array;

    /**
     * Where each container that runs on the machine comes from, by its name, as the updater last reported it.
     *
     * @return array<string, ContainerOrigin>
     */
    public function origins(): array;

    /**
     * Every other complete journal that runs on this machine, as the updater last reported them.
     *
     * @return list<SecondJournal>
     */
    public function secondJournals(): array;

    /**
     * Every sign-in the updater found on this machine, for the journal to take over; none once it stopped reporting.
     *
     * @return list<FoundSignIn>
     */
    public function signIns(): array;

    /**
     * When the updater last reported the containers; none before its first report.
     *
     * @return Option<CarbonImmutable>
     */
    public function reportedAt(): Option;

    /**
     * Whether the updater reported lately, so what it wrote about the containers still holds. The updater of a
     * development checkout never does.
     *
     * @return bool
     */
    public function isReporting(): bool;

    /**
     * The last lines of the container's log as the updater last wrote them; none when it wrote none.
     *
     * @param  string  $container
     * @return Option<string>
     */
    public function logOf(string $container): Option;

    /**
     * What the last update printed, as the updater kept it; none before the first update.
     *
     * @return Option<string>
     */
    public function lastLog(): Option;

    /**
     * Whether the updater kept what an update printed, which it does from the first update on.
     */
    public function hasLastLog(): bool;

    /**
     * The commit the updater says is installed; none while it says none.
     *
     * @return Option<string>
     */
    public function installedByStatus(): Option;

    /**
     * How the install or removal of an extension goes, as the updater last wrote; none when it wrote of none.
     *
     * @return Option<ExtensionRun>
     */
    public function extensionRun(): Option;
}
