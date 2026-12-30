<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerLimit;
use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Dto\MountSource;
use App\Engine\Docker\Dto\ShortLivedContainer;
use App\Engine\Docker\Exceptions\ImageBuildFailed;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\SystemLog\Data\RecordSystemLogEntryData;
use Carbon\CarbonImmutable;
use Closure;
use Domain\Plugins\Contracts\PluginChecker;
use Domain\Plugins\Dto\CheckerDescription;
use Domain\Plugins\Dto\CheckoutSnapshot;
use Domain\Plugins\Dto\CheckReport;
use Domain\Plugins\Dto\CommandmentsConfig;
use Domain\Plugins\Dto\FilesToCheck;
use Domain\Plugins\Dto\ProjectFolders;
use Domain\Plugins\Enums\RunReach;
use Override;
use Psr\Log\LoggerInterface;

/**
 * Checks a snapshot with the Code Commandments the journal builds from one exact commit: a whole project at once, and PHP
 * files that changed by themselves, a batch per container. A container has no network and no keys.
 */
final readonly class CodeCommandmentsChecker implements PluginChecker
{
    /**
     * The key a plugin names it by.
     */
    private const string KEY = 'code-commandments';

    /**
     * The image that holds the checker, on which the tools of plugins run too.
     */
    public const string IMAGE = 'journal-plugin-checker';

    public const string DOCKERFILE = 'domain/Plugins/resources/checker/Dockerfile';

    /**
     * How many files one container checks, which keeps it within its memory and its time.
     */
    private const int FILES_PER_BATCH = 500;

    /**
     * The seconds one container may take for its batch of files.
     */
    private const int SECONDS_LIMIT = 300;

    /**
     * The seconds in which every batch has to begin. With the copy before it and the last batch after it the check ends
     * before the worker of long jobs is stopped.
     */
    private const int STARTS_SECONDS_LIMIT = 1200;

    /**
     * The megabytes of its report Docker keeps for one container; a longer one loses its start and cannot be read.
     */
    private const int LOG_MEGABYTES = 16;

    /**
     * How many of the last lines of the checker's errors the system log keeps.
     */
    private const int ERROR_LINES_KEPT = 20;

    /**
     * The end of the name of a file the checker can judge by itself.
     */
    private const string PHP_FILE = '.php';

    public function __construct(
        private ShortLivedContainerRunner $containers,
        private WholeProjectChecker $projects,
        private LoggerInterface $log,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return self::KEY;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reportOn(
        string $projectId,
        MountSource $data,
        CheckerDescription $description,
        CheckoutSnapshot $snapshot,
        FilesToCheck $files,
        Closure $advance,
    ): CheckReport {
        $read = $snapshot->config->flatMap(CommandmentsConfig::fromJson(...));
        $config = $read->getOrCall(CommandmentsConfig::none(...));

        $judged = array_values(array_filter(
            $snapshot->filesToCheck($files),
            static fn (array $file): bool => $config->judges($file['path']),
        ));

        if ($judged === []) {
            return CheckReport::incomplete('no-files');
        }

        try {
            $report = $this->reportOfFiles($projectId, $data, $snapshot, $files, $judged, $advance)
                ->withoutRules($config->isDisabled(...));

            $unreadable = $description->settingsFile
                ->filter(static fn (): bool => $snapshot->config->isDefined() && $read->isEmpty());

            foreach ($unreadable as $file) {
                return $report->withUnreadableSettings($file);
            }

            return $report;
        } catch (ImageBuildFailed) {
            return CheckReport::incomplete('checker-unavailable');
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function findFolders(array $words, CheckoutSnapshot $snapshot): Option
    {
        return new Some($this->searched($words, $snapshot))
            ->filter(static fn (ContainerResult $result): bool => $result->hasExitedWith(0))
            ->flatMap(static fn (ContainerResult $result): Option => ProjectFolders::fromPrinted($result->output))
            ->filterNot(static fn (ProjectFolders $folders): bool => $folders->isEmpty());
    }

    /**
     * How the command of the plugin ended that looks for the folders in the snapshot.
     *
     * @param  non-empty-list<string>  $words
     * @param  CheckoutSnapshot  $snapshot
     * @return ContainerResult
     */
    private function searched(array $words, CheckoutSnapshot $snapshot): ContainerResult
    {
        $environment = new EnvironmentVariableBag()
            ->with('FOLDER', "/snapshots/{$snapshot->folder}")
            ->with('READS', 'folders');

        $snapshots = MountSource::of(CheckoutSnapshotter::VOLUME)->readOnlyAt('/snapshots');

        $start = ContainerStart::shortLived(self::IMAGE, $environment, [$snapshots])
            ->withCommand($words)
            ->isolatedWithin(ContainerLimit::of(cores: 1, memory: 1));

        $container = new ShortLivedContainer($start, self::SECONDS_LIMIT)->builtFrom(self::DOCKERFILE);
        $result = $this->containers->run($container);

        if (! $result->hasExitedWith(0)) {
            $this->logFailure('folders-not-found', $result);
        }

        return $result;
    }

    /**
     * The report on the files: of the whole project, or of changed files. Changed PHP files are judged by themselves, which
     * takes seconds; a file of another language needs the project around it.
     *
     * @param  string  $projectId
     * @param  MountSource  $data
     * @param  CheckoutSnapshot  $snapshot
     * @param  FilesToCheck  $files
     * @param  non-empty-list<array{path: string, lines?: list<array{int, int}>}>  $judged
     * @param  Closure(int, int): bool  $advance
     * @return CheckReport
     */
    private function reportOfFiles(
        string $projectId,
        MountSource $data,
        CheckoutSnapshot $snapshot,
        FilesToCheck $files,
        array $judged,
        Closure $advance,
    ): CheckReport {
        if ($snapshot->reach->is(RunReach::Project)) {
            $result = $this->projects->resultOf($projectId, $snapshot, $files, [], $advance, new Some($data));

            return $this->projectReport($result, $files);
        }

        $isOnlyPhp = array_all($judged, static fn (array $file): bool => str_ends_with($file['path'], self::PHP_FILE));

        if ($isOnlyPhp) {
            return $this->joinedReport($snapshot->folder, $judged, $advance);
        }

        $report = $this->projects->resultOf($projectId, $snapshot, $files, $judged, $advance);

        return $this->projectReport($report, $files);
    }

    /**
     * The report of a check that read the whole project, with the findings in the files it is for.
     */
    private function projectReport(ContainerResult $result, FilesToCheck $files): CheckReport
    {
        $report = CheckReport::ofContainer($result);

        foreach ($report->reason() as $reason) {
            $this->logFailure($reason, $result);
        }

        return $report->within($files);
    }

    /**
     * Keeps why the checker gave no report, with the last lines of its errors.
     */
    private function logFailure(string $reason, ContainerResult $result): void
    {
        $this->log->warning('The checker gave no report.', [
            'reason' => $reason,
            'exitCode' => $result->exitCode->getOrElse(null),
            'errors' => $result->errors->map(self::lastLinesOf(...))->getOrElse(null),
            RecordSystemLogEntryData::COULD_NOT_WORK => true,
        ]);
    }

    /**
     * The one report of all files, checked a batch at a time. The batches that did not begin in time are left out, and
     * nothing more is checked once the closure says the check does not go on.
     *
     * @param  string  $folder
     * @param  non-empty-list<array{path: string, lines?: list<array{int, int}>}>  $files
     * @param  Closure(int, int): bool  $advance
     * @return CheckReport
     */
    private function joinedReport(string $folder, array $files, Closure $advance): CheckReport
    {
        $latestStart = CarbonImmutable::now()->addSeconds(self::STARTS_SECONDS_LIMIT);
        $total = count($files);
        $checked = 0;
        $reports = [];

        foreach (array_chunk($files, self::FILES_PER_BATCH) as $batch) {
            if (! $advance($checked, $total)) {
                return CheckReport::withoutFiles($files, 'check-ended');
            }

            $reports[] = $this->batchReport($folder, $batch, $latestStart);

            $checked += count($batch);
        }

        return CheckReport::joined($reports);
    }

    /**
     * The report on one batch of files. A batch that begins after the latest start is left out, and so is one without
     * a report from the checker, whose last errors go to the system log.
     *
     * @param  string  $folder
     * @param  list<array{path: string, lines?: list<array{int, int}>}>  $files
     * @param  CarbonImmutable  $latestStart
     * @return CheckReport
     */
    private function batchReport(string $folder, array $files, CarbonImmutable $latestStart): CheckReport
    {
        if ($latestStart->isPast()) {
            return CheckReport::withoutFiles($files, CheckReport::OUT_OF_TIME);
        }

        $changes = PackedFiles::of($files);

        if (! PackedFiles::fits($changes)) {
            return CheckReport::withoutFiles($files, 'too-many-files');
        }

        $result = $this->checked($folder, $changes);
        $report = CheckReport::ofContainer($result);

        foreach ($report->reason() as $reason) {
            $this->logFailure($reason, $result);

            return CheckReport::withoutFiles($files, $reason);
        }

        return $report;
    }

    /**
     * How the checker ended on the packed list of files of the snapshot in the folder.
     */
    private function checked(string $folder, string $changes): ContainerResult
    {
        $environment = new EnvironmentVariableBag()
            ->with('FOLDER', "/snapshots/{$folder}")
            ->with('READS', 'files')
            ->with('CHANGES_0', $changes);

        $snapshots = MountSource::of(CheckoutSnapshotter::VOLUME)->readOnlyAt('/snapshots');
        $limit = ContainerLimit::of(cores: 2, memory: 1);

        $start = ContainerStart::shortLived(self::IMAGE, $environment, [$snapshots])
            ->isolatedWithin($limit)
            ->withLogOf(self::LOG_MEGABYTES);

        $container = new ShortLivedContainer($start, self::SECONDS_LIMIT)->builtFrom(self::DOCKERFILE);

        return $this->containers->run($container);
    }

    /**
     * The last lines of what the checker printed as its errors.
     */
    private static function lastLinesOf(string $errors): string
    {
        $lines = explode("\n", trim($errors));

        return implode("\n", array_slice($lines, -self::ERROR_LINES_KEPT));
    }
}
