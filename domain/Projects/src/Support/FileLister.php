<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Projects\Dto\ListedFolder;
use Domain\Projects\Resources\ProjectStorageResource;

/**
 * Lists the files of a project's storage through the agents' Docker, as the agents' user, without changing a file.
 */
final readonly class FileLister
{
    /**
     * The image.
     */
    private const string IMAGE = 'journal-file-list';

    /**
     * The dockerfile.
     */
    private const string DOCKERFILE = 'domain/Projects/resources/file-list/Dockerfile';

    /**
     * The mounted folder.
     */
    private const string MOUNTED_FOLDER = '/folder';

    /**
     * The seconds limit.
     */
    private const int SECONDS_LIMIT = 300;

    public function __construct(
        private ShortLivedContainerRunner $containers,
        private FolderSourceResolver $folderSources,
        private AccountProviderRegistry $providers,
    ) {}

    /**
     * The storage's files, with the files of the base commit when one is given and the storage holds it; none when the
     * listing did not end in time.
     *
     * @param  ProjectStorageResource  $storage
     * @param  Option<string>  $base
     * @return Option<ListedFolder>
     */
    public function listOf(ProjectStorageResource $storage, Option $base = new None()): Option
    {
        $environment = new EnvironmentVariableBag()
            ->with('FOLDER', self::MOUNTED_FOLDER)
            ->with('PRIVATE_FILES', implode("\n", $this->providers->privateFiles()));

        foreach ($base as $commit) {
            $environment = $environment->with('BASE', $commit);
        }

        $source = $this->folderSources->sourceOf($storage);

        $result = $this->containers->result(self::IMAGE, self::DOCKERFILE, $environment, [
            Mount::readOnly($source, self::MOUNTED_FOLDER),
        ], self::SECONDS_LIMIT);

        return self::listIn($result);
    }

    /**
     * The folder's list the container printed, or none when it did not end well in time.
     *
     * @param  ContainerResult  $result
     * @return Option<ListedFolder>
     */
    private static function listIn(ContainerResult $result): Option
    {
        return Option::fromValue($result->output)
            ->filter(static fn (): bool => $result->hasExitedWith(0))
            ->map(ListedFolder::fromPrinted(...));
    }
}
