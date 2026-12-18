<?php

declare(strict_types=1);

namespace App\Engine\Updates;

use App\Engine\Options\Option;
use App\Engine\Settings\Settings;
use App\Engine\Updates\Dto\ContainerUsage;
use App\Engine\Updates\Dto\ReportedContainer;
use App\Engine\Updates\Dto\UpdateStatus;
use App\Engine\Updates\Exceptions\UpdateRefused;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Config;
use Illuminate\Filesystem\Filesystem;

/**
 * The folder the journal shares with the host updater (scripts/updater.sh): the journal writes whether it updates by
 * itself and requests an update there, and reads the status the updater writes.
 */
final readonly class UpdateFolder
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
     * The file the updater keeps what the last update printed in.
     */
    private const string LAST_LOG = 'last.log';

    public function __construct(
        private Filesystem $files,
        private Settings $settings,
        #[Config('journal.updates.folder')]
        private string $folder,
    ) {}

    /**
     * Writes whether the journal updates by itself, as the setting says now.
     */
    public function writeAutomatic(): void
    {
        $this->writeSwitch(self::AUTOMATIC, 'auto', 'on', 'off');
    }

    /**
     * Writes whether the updater clears the build cache after each update, as the setting says now.
     */
    public function writeBuildCache(): void
    {
        $this->writeSwitch(self::CLEAR_BUILD_CACHE, 'build-cache', 'clear', 'keep');
    }

    /**
     * Writes the word for the switch setting as it is now to the updater's file of that name.
     */
    private function writeSwitch(string $setting, string $file, string $onWord, string $offWord): void
    {
        $this->files->ensureDirectoryExists($this->folder);

        $word = $this->settings->switchOf($setting) ? $onWord : $offWord;

        $this->files->put("{$this->folder}/{$file}", $word.PHP_EOL);
    }

    /**
     * The status the updater last wrote; before it wrote one, only the commit the installer wrote down.
     */
    public function status(): UpdateStatus
    {
        $statusFile = Option::fromValue($this->folder.'/status')->filter($this->files->exists(...))->map($this->files->get(...));

        $requested = $this->requestedAt();
        $installedStatus = UpdateStatus::ofInstalled($this->installedCommit(), $requested);

        return $statusFile->map(UpdateStatus::ofStatusFile(?, $requested))
            ->getOrElse($installedStatus);
    }

    /**
     * Requests that the updater put the journal back to a bare new installation the next time it looks; refused while an
     * update runs.
     */
    public function requestFactoryReset(CarbonImmutable $now): void
    {
        $this->writeRequest('factory-reset', 'yes', $now);
    }

    /**
     * Requests that the updater install the newest version of the branch the next time it looks; refused while an
     * update runs.
     */
    public function requestUpdate(CarbonImmutable $now): void
    {
        $this->writeRequest('request', 'yes', $now);
    }

    /**
     * Requests that the updater remove the journal from the machine, and Docker too when chosen while it holds nothing
     * else; refused while an update runs.
     */
    public function requestUninstall(bool $removesDocker, CarbonImmutable $now): void
    {
        $answer = $removesDocker && $this->isDockerAlone() ? 'yes' : 'no';

        $this->writeRequest('uninstall', $answer, $now);
    }

    /**
     * Whether Docker holds nothing but this journal and the updater can remove it, as it last wrote.
     */
    public function isDockerAlone(): bool
    {
        return $this->fileText('docker-alone')->map(trim(...))->select('yes')->isDefined();
    }

    /**
     * Whether an uninstall was requested that the updater has not taken yet.
     */
    public function isUninstalling(): bool
    {
        return $this->files->exists("{$this->folder}/uninstall");
    }

    /**
     * Writes the updater's request file of that name with its answer; refused while an update runs.
     */
    private function writeRequest(string $file, string $answer, CarbonImmutable $now): void
    {
        if ($this->status()->isUpdating($now)) {
            throw UpdateRefused::alreadyRunning();
        }

        $this->files->ensureDirectoryExists($this->folder);

        $this->files->put("{$this->folder}/{$file}", $answer.PHP_EOL);
    }

    /**
     * Every container of the installation as the updater last reported it; none before its first report.
     *
     * @return list<ReportedContainer>
     */
    public function containers(): array
    {
        $containers = [];

        foreach ($this->reportLines('services') as $line) {
            array_push($containers, ...ReportedContainer::ofLine($line));
        }

        return $containers;
    }

    /**
     * What each container uses now, by its name, as the updater last reported it; none for a container it did not
     * report.
     *
     * @return array<string, ContainerUsage>
     */
    public function usages(): array
    {
        $usages = [];

        foreach ($this->reportLines('usage') as $line) {
            array_push($usages, ...ContainerUsage::ofLine($line));
        }

        return array_column($usages, null, 'name');
    }

    /**
     * When the updater last reported the containers; none before its first report.
     *
     * @return Option<CarbonImmutable>
     */
    public function reportedAt(): Option
    {
        return $this->fileText('reported')->map(trim(...))->map(self::timeOf(...));
    }

    /**
     * The last lines of the container's log as the updater last wrote them; none when it wrote none.
     *
     * @param  string  $container
     * @return Option<string>
     */
    public function logOf(string $container): Option
    {
        $name = basename($container);

        return $this->fileText("logs/{$name}");
    }

    /**
     * What the last update printed, as the updater kept it; none before the first update.
     *
     * @return Option<string>
     */
    public function lastLog(): Option
    {
        return $this->fileText(self::LAST_LOG);
    }

    /**
     * Whether the updater kept what an update printed, which it does from the first update on.
     */
    public function hasLastLog(): bool
    {
        return $this->files->exists("{$this->folder}/".self::LAST_LOG);
    }

    /**
     * The text of a file of the folder; none when it is not there.
     *
     * @param  string  $name
     * @return Option<string>
     */
    private function fileText(string $name): Option
    {
        return Option::fromValue("{$this->folder}/{$name}")->filter($this->files->exists(...))->map($this->files->get(...));
    }

    /**
     * The lines of a report file of the folder that hold anything; none when it is not there.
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
        return Option::fromValue(base_path('.installed-commit'))
            ->filter($this->files->exists(...))
            ->map($this->files->get(...))
            ->map(trim(...));
    }

    /**
     * When the update request the updater has not taken yet was made; none when no request waits.
     *
     * @return Option<CarbonImmutable>
     */
    private function requestedAt(): Option
    {
        $request = Option::fromValue($this->folder.'/request')->filter($this->files->exists(...));

        return $request->map($this->files->lastModified(...))->map(CarbonImmutable::createFromTimestamp(...));
    }
}
