<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Dto\ShortLivedContainer;
use Domain\Projects\Dto\FolderInspection;
use Domain\Projects\Resources\ProjectStorageResource;
use Illuminate\Http\Client\RequestException;

/**
 * Inspects a folder through the agents' Docker, as the agents' user, without changing a file in it.
 */
final readonly class FolderInspector
{
    private const string IMAGE = 'journal-folder-check';

    private const string DOCKERFILE = 'domain/Projects/resources/folder-check/Dockerfile';

    private const string MOUNTED_FOLDER = '/folder';

    private const int SECONDS_LIMIT = 60;

    public function __construct(
        private ShortLivedContainerRunner $containers,
        private FolderSourceResolver $folderSources,
    ) {}

    /**
     * What the inspection found in the connected folder, named in its findings by its place on the server.
     */
    public function inspect(ProjectStorageResource $storage): FolderInspection
    {
        $source = $this->folderSources->sourceOf($storage);

        $environment = new EnvironmentVariableBag()
            ->with('FOLDER', self::MOUNTED_FOLDER)
            ->with('SHOWN_FOLDER', $storage->location);

        $mounts = [$source->readOnlyAt(self::MOUNTED_FOLDER)];

        $start = ContainerStart::shortLived(self::IMAGE, $environment, $mounts);
        $container = new ShortLivedContainer($start, self::SECONDS_LIMIT)->builtFrom(self::DOCKERFILE);

        try {
            return self::reportOf($this->containers->run($container));
        } catch (RequestException $refusal) {
            return FolderInspection::refusedByDocker($storage->location);
        }
    }

    /**
     * What the container found in the folder; a folder whose check did not end well in time is slow.
     */
    private static function reportOf(ContainerResult $result): FolderInspection
    {
        if (! $result->hasExitedWith(0)) {
            return FolderInspection::slow();
        }

        return FolderInspection::fromReport($result->output);
    }
}
