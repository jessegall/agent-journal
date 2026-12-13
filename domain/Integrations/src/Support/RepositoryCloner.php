<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dtos\Container;
use App\Engine\Docker\Dtos\ContainerStart;
use App\Engine\Docker\Dtos\DockerImage;
use App\Engine\Docker\Dtos\Mount;
use Illuminate\Support\Str;
use SensitiveParameter;

/**
 * Clones a repository into a volume of the agents' Docker in a short-lived container, handing the token to the container
 * as an environment value.
 */
final readonly class RepositoryCloner
{
    private const string CLONE_IMAGE = 'journal-git-clone';

    private const string DOCKERFILE = 'domain/Integrations/resources/git-clone/Dockerfile';

    private const string CLONE_SCRIPT_PATH = '/opt/git-clone/clone.sh';

    private const string CONTAINER_CLONE_FOLDER = '/clone';

    private const int SECONDS_LIMIT = 900;

    public function __construct(private DockerService $docker) {}

    /**
     * Clones the repository into the volume and says whether the clone succeeded.
     */
    public function clone(#[SensitiveParameter] string $token, string $repository, string $volume): bool
    {
        $this->docker->buildImage(new DockerImage(self::CLONE_IMAGE, base_path(self::DOCKERFILE)));

        $name = 'journal-git-clone-'.Str::lower((string) Str::ulid());

        $environment = [
            'GITHUB_TOKEN' => $token,
            'REPOSITORY' => $repository,
        ];

        $mounts = [Mount::from(['source' => $volume, 'target' => self::CONTAINER_CLONE_FOLDER, 'isReadOnly' => false])];

        $start = ContainerStart::from([
            'image' => self::CLONE_IMAGE,
            'name' => $name,
            'command' => [
                self::CLONE_SCRIPT_PATH,
            ],
            'environment' => $environment,
            'mounts' => $mounts,
        ]);

        $exitCode = $this->docker->withTemporaryContainer($start, $this->waitForExit(...));

        return $exitCode === 0;
    }

    /**
     * Waits for the container's clone to end and gives its exit code.
     */
    private function waitForExit(Container $container): int
    {
        return $this->docker->waitForExit($container->id, self::SECONDS_LIMIT);
    }
}
