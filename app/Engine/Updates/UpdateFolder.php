<?php

declare(strict_types=1);

namespace App\Engine\Updates;

use App\Engine\Options\Option;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\SignIns\Dto\FoundSignIn;
use App\Engine\Updates\Dto\ContainerOrigin;
use App\Engine\Updates\Dto\ContainerUsage;
use App\Engine\Updates\Dto\PendingRequest;
use App\Engine\Updates\Dto\ReportedContainer;
use App\Engine\Updates\Dto\SecondJournal;
use App\Engine\Updates\Dto\StoppedService;
use App\Engine\Updates\Dto\UpdateStatus;
use App\Engine\Updates\Exceptions\UpdateRefused;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Config;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Filesystem\Filesystem;
use Override;

/**
 * The folders the journal shares with the host updater (scripts/updater.sh): it reads the updater's reports in one and
 * writes its requests in the other.
 */
#[Scoped]
final readonly class UpdateFolder implements Contracts\UpdateFolder
{
    /**
     * The setting that lets the journal install a newer version of its branch by itself.
     */
    public const string AUTOMATIC = 'updates.automatic';

    /**
     * The setting that says whether the updater clears Docker's build cache after each update.
     */
    public const string CLEAR_BUILD_CACHE = 'updates.clear_build_cache';

    /**
     * The setting that says whether the development stack restarts its services on each change of the code.
     */
    public const string HOT_RELOAD = 'developer.hot_reload';

    /**
     * The folder the journal writes its requests in.
     */
    public const string REQUESTS = 'requests';

    /**
     * The folder the updater writes its reports in, which the journal reads.
     */
    public const string REPORTS = 'reports';

    /**
     * The file the updater keeps what the last update printed in.
     */
    private const string LAST_LOG = 'last.log';

    /**
     * How long after its last report the updater counts as not reporting; it reports every 10 seconds.
     */
    private const int SILENT_AFTER_SECONDS = 60;

    public function __construct(
        private Filesystem $files,
        private SharedFileReader $shared,
        private Settings $settings,
        private PendingRequestReader $pending,
        #[Config('journal.updates.folder')]
        private string $folder,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function writeAutomatic(): void
    {
        $this->writeSwitch(self::AUTOMATIC, 'auto', 'on', 'off');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function writeBuildCache(): void
    {
        $this->writeSwitch(self::CLEAR_BUILD_CACHE, 'build-cache', 'clear', 'keep');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function writeHotReload(): void
    {
        $this->writeSwitch(self::HOT_RELOAD, 'hot-reload', 'on', 'off');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function writeNetworkAddress(): void
    {
        $this->writeSwitch(NetworkAddress::SETTING, 'network-switch', 'on', 'off');
    }

    /**
     * Writes the word for the switch setting as it is now to the updater's file of that name.
     */
    private function writeSwitch(string $setting, string $file, string $onWord, string $offWord): void
    {
        $path = $this->requestPath($file);

        $this->files->ensureDirectoryExists(dirname($path));

        $word = $this->settings->switchOf($setting) ? $onWord : $offWord;

        $this->files->put($path, $word.PHP_EOL);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function status(): UpdateStatus
    {
        $statusFile = $this->fileText('status');

        $requested = $this->requestedAt();
        $installedStatus = UpdateStatus::ofInstalled($this->installedCommit(), $requested);

        return $statusFile->map(UpdateStatus::ofStatusFile(?, $requested))
            ->getOrElse($installedStatus);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function requestFactoryReset(CarbonImmutable $now): void
    {
        $this->writeRequest('factory-reset', 'yes', $now);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function requestUpdate(CarbonImmutable $now): void
    {
        $this->writeRequest('request', 'yes', $now);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function requestUninstall(bool $removesDocker, CarbonImmutable $now): void
    {
        $text = $removesDocker && $this->isDockerAlone() ? 'yes' : 'no';

        $this->writeRequest('uninstall', $text, $now);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isDockerAlone(): bool
    {
        return $this->fileText('docker-alone')->map(trim(...))->select('yes')->isDefined();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isUninstalling(): bool
    {
        return $this->pending->of('uninstall')->isDefined();
    }

    /**
     * Writes the updater's request file of that name with its answer; refused while an update runs.
     */
    private function writeRequest(string $file, string $text, CarbonImmutable $now): void
    {
        if ($this->status()->isUpdating($now)) {
            throw UpdateRefused::alreadyRunning();
        }

        $path = $this->requestPath($file);

        $this->files->ensureDirectoryExists(dirname($path));

        $this->files->put($path, $text.PHP_EOL);
    }

    /**
     * Where the request file of that name lies.
     */
    private function requestPath(string $file): string
    {
        return "{$this->folder}/".self::REQUESTS."/{$file}";
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function containers(): array
    {
        $containers = [];

        foreach ($this->reportLines('services') as $line) {
            array_push($containers, ...ReportedContainer::ofLine($line));
        }

        return $containers;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function stoppedServices(): array
    {
        $services = [];

        foreach ($this->reportLines('stopped-services') as $line) {
            array_push($services, ...StoppedService::ofLine($line));
        }

        return $services;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function usages(): array
    {
        return array_column($this->usagesIn('usage'), null, 'name');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function outsideUsages(): array
    {
        return $this->usagesIn('outside-usage');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function origins(): array
    {
        $origins = [];

        foreach ($this->reportLines('origins') as $line) {
            array_push($origins, ...ContainerOrigin::ofLine($line));
        }

        return array_column($origins, null, 'name');
    }

    /**
     * The usages one file of the report holds.
     *
     * @param  string  $report
     * @return list<ContainerUsage>
     */
    private function usagesIn(string $report): array
    {
        $usages = [];

        foreach ($this->reportLines($report) as $line) {
            array_push($usages, ...ContainerUsage::ofLine($line));
        }

        return $usages;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function secondJournals(): array
    {
        $journals = [];

        foreach ($this->reportLines('second-journals') as $line) {
            array_push($journals, ...SecondJournal::ofLine($line));
        }

        return $journals;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function signIns(): array
    {
        if (! $this->isReporting()) {
            return [];
        }

        $signIns = [];

        foreach ($this->reportLines('sign-ins') as $line) {
            array_push($signIns, ...FoundSignIn::ofLine($line));
        }

        return $signIns;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reportedAt(): Option
    {
        return $this->fileText('reported')->map(trim(...))->map(self::timeOf(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isReporting(): bool
    {
        $oldest = CarbonImmutable::now()->subSeconds(self::SILENT_AFTER_SECONDS);

        return $this->reportedAt()
            ->filter(static fn (CarbonImmutable $reported): bool => $reported->isAfter($oldest))
            ->isDefined();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function logOf(string $container): Option
    {
        $name = basename($container);

        return $this->fileText("logs/{$name}");
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function lastLog(): Option
    {
        return $this->fileText(self::LAST_LOG);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function hasLastLog(): bool
    {
        return $this->files->exists($this->reportPath(self::LAST_LOG));
    }

    /**
     * The text of a report; none when it is not there.
     *
     * @param  string  $name
     * @return Option<string>
     */
    private function fileText(string $name): Option
    {
        return $this->shared->textOf($this->reportPath($name));
    }

    /**
     * Where the report of that name lies.
     */
    private function reportPath(string $name): string
    {
        return "{$this->folder}/".self::REPORTS."/{$name}";
    }

    /**
     * The lines of a report that hold anything; none when it is not there.
     *
     * @param  string  $name
     * @return list<string>
     */
    private function reportLines(string $name): array
    {
        foreach ($this->fileText($name) as $report) {
            return array_values(array_filter(explode(PHP_EOL, $report)));
        }

        return [];
    }

    /**
     * The time of a count of seconds since 1970.
     */
    private static function timeOf(string $seconds): CarbonImmutable
    {
        return CarbonImmutable::createFromTimestamp((int) $seconds);
    }

    /**
     * The commit the installer wrote down; none when it wrote none.
     *
     * @return Option<string>
     */
    private function installedCommit(): Option
    {
        return $this->shared->textOf(base_path('.installed-commit'))->map(trim(...));
    }

    /**
     * When the update request that is not done yet was made or taken; none when no request waits.
     *
     * @return Option<CarbonImmutable>
     */
    private function requestedAt(): Option
    {
        return $this->pending->of('request')->map(static fn (PendingRequest $request): CarbonImmutable => $request->at);
    }
}
