<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Docker\Dto\MountSource;
use App\Engine\Docker\Dto\ShortLivedContainer;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\SystemLog\Data\RecordSystemLogEntryData;
use Domain\Plugins\Dto\CheckoutSnapshot;
use Illuminate\Support\Str;
use Psr\Log\LoggerInterface;

/**
 * Unpacks the files a machine sent from the folder a project is linked to, through the agents' Docker without a
 * network, into a folder of its own in the private snapshot volume.
 */
final readonly class LinkedFolderSnapshotter
{
    private const string IMAGE = 'journal-plugin-received';

    private const string DOCKERFILE = 'domain/Plugins/resources/received/Dockerfile';

    private const int SECONDS_LIMIT = 300;

    public function __construct(
        private ShortLivedContainerRunner $containers,
        private ReceivedFileDisk $received,
        private LoggerInterface $log,
    ) {}

    /**
     * The snapshot of the files that were sent for the run, laid over the copy in the base folder when one is named.
     *
     * @param  string  $runId
     * @param  Option<string>  $base
     * @return CheckoutSnapshot
     */
    public function snapshotFor(string $runId, Option $base = new None()): CheckoutSnapshot
    {
        $folder = strtolower((string) Str::ulid());

        $environment = new EnvironmentVariableBag()
            ->with('ARCHIVE', '/received/'.ReceivedFileDisk::ARCHIVE)
            ->with('TARGET', "/snapshots/{$folder}");

        foreach ($base as $copy) {
            $environment = $environment->with('BASE', "/snapshots/{$copy}");
        }

        $mounts = [
            Mount::readOnly($this->received->folderOf($runId), '/received'),
            MountSource::of(CheckoutSnapshotter::VOLUME)->mountAt('/snapshots', false),
        ];

        $start = ContainerStart::shortLived(self::IMAGE, $environment, $mounts)->withoutNetwork();
        $container = new ShortLivedContainer($start, self::SECONDS_LIMIT)->builtFrom(self::DOCKERFILE);
        $result = $this->containers->run($container);
        $snapshot = self::snapshotOf($result, $folder);

        if (! $snapshot->isCaptured()) {
            $this->logFailure($runId, $result);
        }

        return $snapshot;
    }

    /**
     * The snapshot as the container printed it; unavailable when the container failed.
     */
    private static function snapshotOf(ContainerResult $result, string $folder): CheckoutSnapshot
    {
        if (! $result->hasExitedWith(0)) {
            return CheckoutSnapshot::unavailable($folder);
        }

        return CheckoutSnapshot::fromPrinted($folder, $result->output);
    }

    /**
     * Keeps why the files of the run could not be used, with the last line of the container.
     */
    private function logFailure(string $runId, ContainerResult $result): void
    {
        $this->log->warning('The files sent for a check could not be used.', [
            'run' => $runId,
            'exitCode' => $result->exitCode->getOrElse(null),
            'lastLine' => array_last(explode("\n", trim($result->printed()))),
            RecordSystemLogEntryData::COULD_NOT_WORK => true,
        ]);
    }
}
