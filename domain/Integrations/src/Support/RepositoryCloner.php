<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\ContainerInspection;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\DockerImage;
use App\Engine\Docker\Dto\Mount;
use Domain\Integrations\Dto\CloneAttempt;
use Illuminate\Container\Attributes\Config;
use PhpOption\Option;

/**
 * Clones a repository into a project's volume in a container named after its attempt, whose Git requests from the
 * journal the login with a one-time token, so a retry after a crash finds the attempt that ran.
 */
final readonly class RepositoryCloner
{
    /**
     * The clone image.
     */
    private const string CLONE_IMAGE = 'journal-git-clone';

    /**
     * The dockerfile.
     */
    private const string DOCKERFILE = 'domain/Integrations/resources/git-clone/Dockerfile';

    /**
     * The container clone folder.
     */
    private const string CONTAINER_CLONE_FOLDER = '/clone';

    /**
     * The journal host.
     */
    private const string JOURNAL_HOST = 'journal';

    /**
     * The seconds limit.
     */
    private const int SECONDS_LIMIT = 900;

    public function __construct(
        private DockerService $docker,
        #[Config('journal.docker.journal_address')]
        private string $journalAddress,
        #[Config('journal.docker.journal_origin')]
        private string $journalOrigin,
    ) {}

    /**
     * The container of an attempt that started before, running or ended, if Docker holds it.
     *
     * @param  string  $containerName
     * @return Option<string>
     */
    public function findAttempt(string $containerName): Option
    {
        return Option::fromValue($this->docker->inspectNamed($containerName))->map(self::idOf(...));
    }

    /**
     * Starts the attempt's container and gives its id.
     */
    public function start(CloneAttempt $attempt): string
    {
        $this->docker->buildImage(new DockerImage(self::CLONE_IMAGE, base_path(self::DOCKERFILE)));

        $start = ContainerStart::from([
            'image' => self::CLONE_IMAGE,
            'name' => $attempt->containerName,
            'command' => [],
            'environment' => [
                'REPOSITORY' => $attempt->repository,
                'BRANCH' => $attempt->branch,
                'COMMIT' => $attempt->commit,
                'CLONE_TOKEN' => $attempt->cloneToken,
                'JOURNAL_ORIGIN' => $this->journalOrigin,
            ],
            'hosts' => [
                self::JOURNAL_HOST => $this->journalAddress,
            ],
            'mounts' => [
                Mount::from([
                    'source' => $attempt->volume,
                    'target' => self::CONTAINER_CLONE_FOLDER,
                    'isReadOnly' => false,
                ]),
            ],
        ]);

        return $this->docker->startContainer($start)->id;
    }

    /**
     * Waits for the attempt's container to end, gives its exit code and removes it.
     */
    public function resultOf(string $containerId): int
    {
        $exitCode = $this->docker->waitForExit($containerId, self::SECONDS_LIMIT);

        $this->docker->removeContainer($containerId);

        return $exitCode;
    }

    /**
     * The id of a container.
     */
    private static function idOf(ContainerInspection $container): string
    {
        return $container->id;
    }
}
