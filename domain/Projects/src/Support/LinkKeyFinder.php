<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Docker\Dto\ShortLivedContainer;

/**
 * Checks a project folder, as an agent sees it, for a journal link key the folder's own Docker could reach, such as one
 * left in a .journal.bak folder by an older link.
 */
final readonly class LinkKeyFinder
{
    private const string IMAGE = 'journal-link-key-check';

    private const string DOCKERFILE = 'domain/Projects/resources/link-key-check/Dockerfile';

    private const int SECONDS_LIMIT = 60;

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

        $start = ContainerStart::shortLived(self::IMAGE, $environment, $projectMounts)->withoutNetwork();
        $container = new ShortLivedContainer($start, self::SECONDS_LIMIT)->builtFrom(self::DOCKERFILE);

        return $this->containers->run($container)->hasExitedWith(self::EXIT_KEY_FOUND);
    }
}
