<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dtos\Container;
use App\Engine\Docker\Dtos\ContainerStart;
use App\Engine\Docker\Dtos\DockerImage;
use App\Engine\Docker\Dtos\Mount;
use Domain\Projects\Dtos\CheckoutStart;
use Domain\Projects\Exceptions\ProjectRefused;
use Illuminate\Support\Str;

/**
 * Reads where a folder of the agents' Docker starts, or makes a separate copy of it in a volume, in a short-lived container.
 */
final readonly class CheckoutGitRunner
{
    private const string IMAGE = 'journal-checkout';

    private const string DOCKERFILE = 'domain/Projects/resources/checkout/Dockerfile';

    private const string SOURCE_FOLDER = '/source';

    private const string COPY_FOLDER = '/copy';

    private const int SECONDS_LIMIT = 900;

    private const int EXIT_NO_GIT = 3;

    private const int EXIT_NO_COMMIT = 4;

    public function __construct(private DockerService $docker) {}

    /**
     * The commit and branch the folder or volume holds now.
     */
    public function read(string $source): CheckoutStart
    {
        $start = $this->startOf('read', $source, [], []);

        return $this->docker->withTemporaryContainer($start, $this->reportOf(...));
    }

    /**
     * Makes the copy of the source in the volume, on a branch named from the given name, and gives where it starts.
     *
     * @return CheckoutStart
     *
     * @throws ProjectRefused when the source has no Git repository or no commit
     */
    public function copy(string $source, string $volume, string $branch): CheckoutStart
    {
        $mounts = [Mount::from(['source' => $volume, 'target' => self::COPY_FOLDER, 'isReadOnly' => false])];
        $start = $this->startOf('copy', $source, $mounts, ['BRANCH' => $branch]);

        return $this->docker->withTemporaryContainer($start, $this->reportOf(...));
    }

    /**
     * The container that runs the script in the mode, with the source mounted read only beside the other mounts.
     *
     * @param  list<Mount>  $mounts
     * @param  array<string, string>  $environment
     * @return ContainerStart
     */
    private function startOf(string $mode, string $source, array $mounts, array $environment): ContainerStart
    {
        $this->docker->buildImage(new DockerImage(self::IMAGE, base_path(self::DOCKERFILE)));

        return ContainerStart::from([
            'image' => self::IMAGE,
            'name' => self::IMAGE.'-'.Str::lower((string) Str::ulid()),
            'command' => [],
            'environment' => [
                'MODE' => $mode,
                ...$environment,
            ],
            'mounts' => [
                Mount::from(['source' => $source, 'target' => self::SOURCE_FOLDER, 'isReadOnly' => true]),
                ...$mounts,
            ],
            'workingFolder' => '/',
        ]);
    }

    /**
     * Where the folder starts, as the script printed it; a refusal when it has no Git, no commit, or Git failed.
     */
    private function reportOf(Container $container): CheckoutStart
    {
        $exitCode = $this->docker->waitForExit($container->id, self::SECONDS_LIMIT);

        return match ($exitCode) {
            0 => CheckoutStart::fromReport($this->docker->outputOf($container->id)),
            self::EXIT_NO_GIT => throw ProjectRefused::noGit(),
            self::EXIT_NO_COMMIT => throw ProjectRefused::emptyRepository(),
            default => throw ProjectRefused::checkoutNotPrepared(),
        };
    }
}
