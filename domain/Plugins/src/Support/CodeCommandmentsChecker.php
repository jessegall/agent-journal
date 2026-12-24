<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerLimit;
use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Dto\MountSource;
use App\Engine\Docker\Exceptions\ImageBuildFailed;
use Carbon\CarbonImmutable;
use Closure;
use Domain\Plugins\Contracts\PluginChecker;
use Domain\Plugins\Dto\CheckerDescription;
use Domain\Plugins\Dto\CheckoutSnapshot;
use Domain\Plugins\Dto\CheckReport;
use Domain\Plugins\Dto\CommandmentsConfig;
use Domain\Plugins\Dto\FilesToCheck;
use Override;
use Psr\Log\LoggerInterface;

/**
 * Checks the files of a snapshot with the Code Commandments the journal builds from one exact commit, in a container
 * of its own without network, keys or anything to write to but its scratch folder. Each container checks a batch of the
 * files, one after the other, as each file is judged by itself. The files and rules the project left out in its own
 * settings stay out.
 */
final readonly class CodeCommandmentsChecker implements PluginChecker
{
    /**
     * The key a plugin names it by.
     */
    private const string KEY = 'code-commandments';

    /**
     * The image.
     */
    private const string IMAGE = 'journal-plugin-checker';

    /**
     * The dockerfile.
     */
    private const string DOCKERFILE = 'domain/Plugins/resources/checker/Dockerfile';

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
     * The reason of a batch that did not end or begin in time.
     */
    private const string OUT_OF_TIME = 'checker-timeout';

    /**
     * The megabytes of its report Docker keeps for one container; a longer one loses its start and cannot be read.
     */
    private const int LOG_MEGABYTES = 16;

    /**
     * How many of the last lines of the checker's errors the system log keeps.
     */
    private const int ERROR_LINES_KEPT = 20;

    /**
     * The most bytes the list of files may take once packed, below what one environment variable holds.
     */
    private const int CHANGES_BYTES_LIMIT = 120_000;

    /**
     * The exit codes that come with a report: a complete one and an incomplete one.
     */
    private const array REPORT_EXIT_CODES = [0, 3];

    public function __construct(private ShortLivedContainerRunner $containers, private LoggerInterface $log) {}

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
            $report = $this->joinedReport($snapshot->folder, $judged, $advance)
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
            return CheckReport::withoutFiles($files, self::OUT_OF_TIME);
        }

        $changes = base64_encode((string) gzencode((string) json_encode($files)));

        if (strlen($changes) > self::CHANGES_BYTES_LIMIT) {
            return CheckReport::withoutFiles($files, 'too-many-files');
        }

        $result = $this->checked($folder, $changes);
        $report = self::reportIn($result);

        foreach ($report->reason() as $reason) {
            $this->log->warning('The checker gave no report on a batch of files.', [
                'reason' => $reason,
                'files' => count($files),
                'exitCode' => $result->exitCode->getOrElse(null),
                'errors' => $result->errors->map(self::lastLinesOf(...))->getOrElse(null),
            ]);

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
            ->with('CHANGES', $changes);

        $snapshots = MountSource::of(CheckoutSnapshotter::VOLUME)->readOnlyAt('/snapshots');
        $limit = ContainerLimit::of(cores: 2, memory: 1);

        $start = ContainerStart::shortLived(self::IMAGE, $environment, [$snapshots])
            ->isolatedWithin($limit)
            ->withLogOf(self::LOG_MEGABYTES);

        return $this->containers->resultOfBuild(self::DOCKERFILE, $start, self::SECONDS_LIMIT);
    }

    /**
     * The report the checker printed; an incomplete one with the reason when it printed none.
     */
    private static function reportIn(ContainerResult $result): CheckReport
    {
        return match (true) {
            array_any(self::REPORT_EXIT_CODES, $result->hasExitedWith(...)) => CheckReport::fromPrinted($result->output),
            $result->isOutOfMemory => CheckReport::incomplete('checker-out-of-memory'),
            $result->exitCode->isEmpty() => CheckReport::incomplete(self::OUT_OF_TIME),
            default => CheckReport::incomplete('checker-failed'),
        };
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
