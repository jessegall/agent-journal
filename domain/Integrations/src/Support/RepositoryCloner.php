<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\ContainerInspection;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\DockerImage;
use App\Engine\Docker\Dto\Mount;
use Domain\Integrations\Dto\CloneAttempt;
use Domain\Integrations\Dto\PushAttempt;
use Illuminate\Container\Attributes\Config;
use PhpOption\Option;

/**
 * Clones a repository into a project's volume, or pushes a project's volume to its new repository, in a container named
 * after its attempt, whose Git requests from the journal the login with a one-time token, so a retry after a crash finds
 * the attempt that ran.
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
     * Starts the clone of the attempt's repository into its volume, and gives the container's id.
     */
    public function start(CloneAttempt $attempt): string
    {
        $environment = [
            'MODE' => 'clone',
            'REPOSITORY' => $attempt->repository,
            'BRANCH' => $attempt->branch,
            'COMMIT' => $attempt->commit,
            'LOGIN_TOKEN' => $attempt->cloneToken,
            'LOGIN_URL' => $this->loginUrlOf('integrations.imports.credentials'),
        ];

        return $this->startIn($attempt->containerName, $attempt->volume, $environment);
    }

    /**
     * Starts the push of the attempt's volume to its new repository, and gives the container's id.
     */
    public function startPush(PushAttempt $attempt): string
    {
        $environment = [
            'MODE' => 'push',
            'REPOSITORY' => $attempt->repository,
            'LOGIN_TOKEN' => $attempt->loginToken,
            'LOGIN_URL' => $this->loginUrlOf('integrations.publications.credentials'),
        ];

        return $this->startIn($attempt->containerName, $attempt->volume, $environment);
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

    /**
     * Starts the Git container of the name on the volume with the work's settings, and gives its id.
     *
     * @param  string  $name
     * @param  string  $volume
     * @param  array<string, string>  $environment
     * @return string
     */
    private function startIn(string $name, string $volume, array $environment): string
    {
        $this->docker->buildImage(new DockerImage(self::CLONE_IMAGE, base_path(self::DOCKERFILE)));

        $start = ContainerStart::from([
            'image' => self::CLONE_IMAGE,
            'name' => $name,
            'command' => [],
            'environment' => $environment,
            'hosts' => [
                self::JOURNAL_HOST => $this->journalAddress,
            ],
            'mounts' => [
                Mount::from([
                    'source' => $volume,
                    'target' => self::CONTAINER_CLONE_FOLDER,
                    'isReadOnly' => false,
                ]),
            ],
        ]);

        return $this->docker->startContainer($start)->id;
    }

    /**
     * The address of the route as the container reaches the journal.
     */
    private function loginUrlOf(string $route): string
    {
        $path = route($route, absolute: false);

        return $this->journalOrigin.$path;
    }
}
