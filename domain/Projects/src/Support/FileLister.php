<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dtos\Container;
use App\Engine\Docker\Dtos\Mount;
use Domain\Projects\Dtos\ListedFolder;
use Domain\Projects\Models\ProjectStorage;
use PhpOption\Option;

/**
 * Lists the files of a project's storage through the agents' Docker, as the agents' user, without changing a file.
 */
final readonly class FileLister
{
    private const string IMAGE = 'journal-file-list';

    private const string DOCKERFILE = 'domain/Projects/resources/file-list/Dockerfile';

    private const string MOUNTED_FOLDER = '/folder';

    private const int SECONDS_LIMIT = 300;

    public function __construct(
        private DockerService $docker,
        private ShortLivedContainerRunner $containers,
        private FolderSourceResolver $folderSources,
    ) {}

    /**
     * The storage's files, with the files of the base commit when one is given and the storage holds it; none when the
     * listing did not end in time.
     *
     * @param  ProjectStorage  $storage
     * @param  Option<string>  $base
     * @return Option<ListedFolder>
     */
    public function listOf(ProjectStorage $storage, Option $base): Option
    {
        $environment = [
            'FOLDER' => self::MOUNTED_FOLDER,
            'BASE' => $base->getOrElse(''),
        ];

        $source = $this->folderSources->sourceOf($storage);

        return $this->containers->run(self::IMAGE, self::DOCKERFILE, $environment, [
            Mount::readOnly($source, self::MOUNTED_FOLDER),
        ], $this->listIn(...));
    }

    /**
     * What the container printed, or none when it did not end in time.
     *
     * @param  Container  $container
     * @return Option<ListedFolder>
     */
    private function listIn(Container $container): Option
    {
        $exitCode = $this->docker->waitForExit($container->id, self::SECONDS_LIMIT);
        $printed = $this->docker->outputOf($container->id);

        return Option::fromValue($printed)
            ->filter(static fn (): bool => $exitCode === 0)
            ->map(ListedFolder::fromPrinted(...));
    }
}
