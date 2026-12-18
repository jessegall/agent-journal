<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Dto\Mount;

/**
 * Checks a project folder, as an agent sees it, for a journal link key the folder's own Docker could reach, such as one
 * left in a .journal.bak folder by an older link.
 */
final readonly class LinkKeyFinder
{
    /**
     * The image.
     */
    private const string IMAGE = 'journal-link-key-check';

    /**
     * The dockerfile.
     */
    private const string DOCKERFILE = 'domain/Projects/resources/link-key-check/Dockerfile';

    /**
     * The seconds limit.
     */
    private const int SECONDS_LIMIT = 60;

    /**
     * The exit key found.
     */
    private const int EXIT_KEY_FOUND = 3;

    public function __construct(private ShortLivedContainerRunner $containers) {}

    /**
     * Whether the folder, mounted as the agent has it with its hidden parts, holds a link key.
     *
     * @param  list<Mount>  $projectMounts
     * @return bool
     */
    public function holdsKey(array $projectMounts): bool
    {
        $environment = new EnvironmentVariableBag()->with('FOLDER', ProjectFolderSource::FOLDER);

        $result = $this->containers->resultWithoutNetwork(
            self::IMAGE,
            self::DOCKERFILE,
            $environment,
            $projectMounts,
            self::SECONDS_LIMIT,
        );

        return $result->hasExitedWith(self::EXIT_KEY_FOUND);
    }
}
