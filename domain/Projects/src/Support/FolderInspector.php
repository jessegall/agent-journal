<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Dto\Mount;
use Domain\Projects\Dto\FolderInspection;
use Domain\Projects\Models\ProjectStorage;
use Illuminate\Http\Client\RequestException;

/**
 * Inspects a folder through the agents' Docker, as the agents' user, without changing a file in it.
 */
final readonly class FolderInspector
{
    /**
     * The image.
     */
    private const string IMAGE = 'journal-folder-check';

    /**
     * The dockerfile.
     */
    private const string DOCKERFILE = 'domain/Projects/resources/folder-check/Dockerfile';

    /**
     * The mounted folder.
     */
    private const string MOUNTED_FOLDER = '/folder';

    /**
     * The seconds limit.
     */
    private const int SECONDS_LIMIT = 60;

    public function __construct(
        private ShortLivedContainerRunner $containers,
        private FolderSourceResolver $folderSources,
    ) {}

    /**
     * What the inspection found in the connected folder, named in its findings by its place on the server.
     */
    public function inspect(ProjectStorage $storage): FolderInspection
    {
        $source = $this->folderSources->sourceOf($storage);

        $environment = new EnvironmentVariableBag()
            ->with('FOLDER', self::MOUNTED_FOLDER)
            ->with('SHOWN_FOLDER', $storage->location);

        $mounts = [
            Mount::readOnly($source, self::MOUNTED_FOLDER),
        ];

        try {
            $result = $this->containers->result(
                self::IMAGE,
                self::DOCKERFILE,
                $environment,
                $mounts,
                self::SECONDS_LIMIT,
            );

            return self::reportOf($result);
        } catch (RequestException $refusal) {
            return FolderInspection::refusedByDocker($source);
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
