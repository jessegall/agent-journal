<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Dto\ShortLivedContainer;
use App\Engine\Projects\Dto\WorkingFolder;
use Domain\Projects\Enums\LinkKeyCheck;

/**
 * Checks a project folder, as an agent sees it, for a journal link key the folder's own Docker could reach, such as one
 * left in a .journal.bak folder by an older link.
 */
final readonly class LinkKeyFinder
{
    private const string IMAGE = 'journal-link-key-check';

    private const string DOCKERFILE = 'domain/Projects/resources/link-key-check/Dockerfile';

    private const int SECONDS_LIMIT = 60;

    private const int EXIT_CLEAN = 0;

    private const int EXIT_KEY_FOUND = 3;

    public function __construct(private ShortLivedContainerRunner $containers) {}

    /**
     * Looks through the folder, mounted as the agent has it with its hidden parts, for a link key; a look that did not
     * end well, such as one that ran out of time, is unfinished.
     */
    public function check(WorkingFolder $folder): LinkKeyCheck
    {
        $environment = new EnvironmentVariableBag()->with('FOLDER', $folder->path);

        $start = ContainerStart::shortLived(self::IMAGE, $environment, $folder->mounts)->withoutNetwork();
        $container = new ShortLivedContainer($start, self::SECONDS_LIMIT)->builtFrom(self::DOCKERFILE);

        $result = $this->containers->run($container);

        if ($result->hasExitedWith(self::EXIT_CLEAN)) {
            return LinkKeyCheck::Clean;
        }

        if ($result->hasExitedWith(self::EXIT_KEY_FOUND)) {
            return LinkKeyCheck::Found;
        }

        return LinkKeyCheck::Unfinished;
    }
}
