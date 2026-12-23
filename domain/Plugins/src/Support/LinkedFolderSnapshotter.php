<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Docker\Dto\MountSource;
use Domain\Plugins\Dto\CheckoutSnapshot;
use Illuminate\Support\Str;

/**
 * Unpacks the files a machine sent from the folder a project is linked to, through the agents' Docker without a
 * network, into a folder of its own in the private snapshot volume.
 */
final readonly class LinkedFolderSnapshotter
{
    /**
     * The image.
     */
    private const string IMAGE = 'journal-plugin-received';

    /**
     * The dockerfile.
     */
    private const string DOCKERFILE = 'domain/Plugins/resources/received/Dockerfile';

    /**
     * The seconds limit.
     */
    private const int SECONDS_LIMIT = 300;

    public function __construct(private ShortLivedContainerRunner $containers, private ReceivedFileStore $received) {}

    /**
     * The snapshot of the files that were sent for the run.
     */
    public function snapshotFor(string $runId): CheckoutSnapshot
    {
        $folder = strtolower((string) Str::ulid());

        $environment = new EnvironmentVariableBag()
            ->with('ARCHIVE', '/received/'.ReceivedFileStore::ARCHIVE)
            ->with('TARGET', "/snapshots/{$folder}");

        $result = $this->containers->resultWithoutNetwork(self::IMAGE, self::DOCKERFILE, $environment, [
            Mount::readOnly($this->received->folderOf($runId), '/received'),
            MountSource::of(CheckoutSnapshotter::VOLUME)->mountAt('/snapshots', false),
        ], self::SECONDS_LIMIT);

        if (! $result->hasExitedWith(0)) {
            return CheckoutSnapshot::unavailable($folder);
        }

        return CheckoutSnapshot::fromPrinted($folder, $result->output);
    }
}
