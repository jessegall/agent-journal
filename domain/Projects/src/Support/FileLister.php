<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Drivers\Accounts\Providers\AccountProviderRegistry;
use Domain\Projects\Dto\ListedFolder;
use Domain\Projects\Models\ProjectStorage;
use PhpOption\Option;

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
     * @param  ProjectStorage  $storage
     * @param  Option<string>  $base
     * @return Option<ListedFolder>
     */
    public function listOf(ProjectStorage $storage, Option $base): Option
    {
        $environment = [
            'FOLDER' => self::MOUNTED_FOLDER,
            'BASE' => $base->getOrElse(''),
            'PRIVATE_FILES' => implode("\n", $this->privateFiles()),
        ];

        $source = $this->folderSources->sourceOf($storage);

        $result = $this->containers->result(self::IMAGE, self::DOCKERFILE, $environment, [
            Mount::readOnly($source, self::MOUNTED_FOLDER),
        ], self::SECONDS_LIMIT);

        return self::listIn($result);
    }

    /**
     * The names of the private files of every program, which no transfer carries.
     *
     * @return list<string>
     */
    private function privateFiles(): array
    {
        $names = [];

        foreach ($this->providers->all() as $provider) {
            $names = [
                ...$names,
                ...$provider->instructionFiles()->privateFiles,
            ];
        }

        return $names;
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
