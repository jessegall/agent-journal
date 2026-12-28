<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerInspection;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\DockerImage;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Docker\Dto\ShortLivedContainer;
use App\Engine\Options\Option;
use Domain\Integrations\Dto\CloneAttempt;
use Domain\Integrations\Dto\PushAttempt;
use Illuminate\Container\Attributes\Config;

/**
 * Clones a repository into a project's volume, or pushes a project's volume to its new repository, in a container named
 * after its attempt, whose Git requests from the journal the login with a one-time token, so a retry after a crash finds
 * the attempt that ran.
 */
final readonly class RepositoryCopier
{
    private const string CLONE_IMAGE = 'journal-git-clone';

    private const string DOCKERFILE = 'domain/Integrations/resources/git-clone/Dockerfile';

    private const string CONTAINER_CLONE_FOLDER = '/clone';

    private const string JOURNAL_HOST = 'journal';

    private const int SECONDS_LIMIT = 900;

    public function __construct(
        private DockerService $docker,
        private ShortLivedContainerRunner $containers,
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
        return $this->docker->inspectNamed($containerName)->map(self::idOf(...));
    }

    /**
     * Starts the clone of the attempt's repository into its volume, and gives the container's id.
     */
    public function start(CloneAttempt $attempt): string
    {
        $login = $this->loginWith($attempt->cloneToken, 'integrations.imports.credentials');

        $environment = $login
            ->with('MODE', 'clone')
            ->with('REPOSITORY', $attempt->repository)
            ->with('BRANCH', $attempt->branch);

        foreach ($attempt->commit as $commit) {
            $environment = $environment->with('COMMIT', $commit);
        }

        $mount = Mount::writable($attempt->volume, self::CONTAINER_CLONE_FOLDER);

        return $this->startWith($attempt->containerName, $mount, $environment);
    }

    /**
     * Starts the push of the attempt's volume, which it can only read, to its new repository, and gives the container's
     * id.
     */
    public function startPush(PushAttempt $attempt): string
    {
        $login = $this->loginWith($attempt->loginToken, 'integrations.publications.credentials');

        $environment = $login
            ->with('MODE', 'push')
            ->with('GIT_HOST', self::addressOf($attempt->host))
            ->with('REPOSITORY', $attempt->repository);

        $mount = Mount::readOnly($attempt->volume, self::CONTAINER_CLONE_FOLDER);

        return $this->startWith($attempt->containerName, $mount, $environment);
    }

    /**
     * Makes the repository the origin of the volume that was pushed to it, in a container without a login or a network.
     */
    public function followPushed(string $host, string $repository, string $volume): void
    {
        $environment = new EnvironmentVariableBag()
            ->with('MODE', 'follow')
            ->with('GIT_HOST', self::addressOf($host))
            ->with('REPOSITORY', $repository);

        $mounts = [Mount::writable($volume, self::CONTAINER_CLONE_FOLDER)];

        $start = ContainerStart::shortLived(self::CLONE_IMAGE, $environment, $mounts)->withoutNetwork();

        $this->containers->run(new ShortLivedContainer($start, self::SECONDS_LIMIT)->builtFrom(self::DOCKERFILE));
    }

    /**
     * The environment with the token and the address Git gets its login from.
     */
    private function loginWith(string $token, string $route): EnvironmentVariableBag
    {
        return new EnvironmentVariableBag()
            ->with('LOGIN_TOKEN', $token)
            ->with('LOGIN_URL', $this->loginUrlOf($route));
    }

    /**
     * Waits for the attempt's container to end, gives its exit code and removes it.
     */
    public function resultOf(string $containerId): int
    {
        try {
            return $this->docker->waitForExit($containerId, self::SECONDS_LIMIT);
        } finally {
            // Also one that ran out of time, as it would keep the volume of the project in use.
            $this->docker->removeContainer($containerId);
        }
    }

    /**
     * The address of the server the container reaches its repository at.
     */
    private static function addressOf(string $host): string
    {
        return "https://{$host}";
    }

    /**
     * The id of a container.
     */
    private static function idOf(ContainerInspection $container): string
    {
        return $container->id;
    }

    /**
     * Starts the Git container of the name on the mounted volume with the work's settings, and gives its id.
     *
     * @param  string  $name
     * @param  Mount  $mount
     * @param  EnvironmentVariableBag  $environment
     * @return string
     */
    private function startWith(string $name, Mount $mount, EnvironmentVariableBag $environment): string
    {
        $this->docker->buildImage(new DockerImage(self::CLONE_IMAGE, base_path(self::DOCKERFILE)));

        $start = new ContainerStart(
            image: self::CLONE_IMAGE,
            name: $name,
            command: [],
            environment: $environment,
            hosts: [self::JOURNAL_HOST => $this->journalAddress],
            mounts: [$mount],
        );

        return $this->docker->startContainer($start->asTemporary())->id;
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
