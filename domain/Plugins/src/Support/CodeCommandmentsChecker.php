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
use Domain\Plugins\Contracts\PluginChecker;
use Domain\Plugins\Dto\CheckoutSnapshot;
use Domain\Plugins\Dto\CheckReport;
use Domain\Plugins\Dto\PluginManifest;
use Domain\Plugins\Models\PluginRelease;
use Override;

/**
 * Checks the PHP files of a snapshot with the Code Commandments the journal builds from one exact commit, in a container
 * of its own without network, keys or anything to write to but its scratch folder.
 */
final readonly class CodeCommandmentsChecker implements PluginChecker
{
    /**
     * The image.
     */
    private const string IMAGE = 'journal-plugin-checker';

    /**
     * The dockerfile.
     */
    private const string DOCKERFILE = 'domain/Plugins/resources/checker/Dockerfile';

    /**
     * The seconds limit.
     */
    private const int SECONDS_LIMIT = 300;

    /**
     * The most bytes the list of files may take once packed, below what one environment variable holds.
     */
    private const int CHANGES_BYTES_LIMIT = 120_000;

    /**
     * The exit codes that come with a report: a complete one and an incomplete one.
     */
    private const array REPORT_EXIT_CODES = [0, 3];

    public function __construct(private ShortLivedContainerRunner $containers) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reportOn(PluginRelease $release, string $checkKey, CheckoutSnapshot $snapshot): CheckReport
    {
        $manifest = PluginManifest::of($release->manifest);
        $files = $snapshot->filesToCheck($manifest->pathsOf($checkKey));

        if ($files === []) {
            return CheckReport::incomplete('no-php-files');
        }

        $changes = base64_encode((string) gzencode((string) json_encode($files)));

        if (strlen($changes) > self::CHANGES_BYTES_LIMIT) {
            return CheckReport::incomplete('too-many-files');
        }

        try {
            return self::reportIn($this->checked($snapshot->folder, $changes));
        } catch (ImageBuildFailed) {
            return CheckReport::incomplete('checker-unavailable');
        }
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
        $start = ContainerStart::shortLived(self::IMAGE, $environment, [$snapshots])->isolatedWithin($limit);

        return $this->containers->resultOfBuild(self::DOCKERFILE, $start, self::SECONDS_LIMIT);
    }

    /**
     * The report the checker printed; an incomplete one with the reason when it ran out of time or printed none.
     */
    private static function reportIn(ContainerResult $result): CheckReport
    {
        if ($result->exitCode->isEmpty()) {
            return CheckReport::incomplete('checker-timeout');
        }

        if (array_any(self::REPORT_EXIT_CODES, $result->hasExitedWith(...))) {
            return CheckReport::fromPrinted($result->output);
        }

        return CheckReport::incomplete('checker-failed');
    }
}
