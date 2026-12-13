<?php

declare(strict_types=1);

namespace App\Engine\Docker;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dtos\Container;
use App\Engine\Docker\Dtos\ContainerStart;
use App\Engine\Docker\Dtos\DockerImage;
use App\Engine\Docker\Dtos\Mount;
use Closure;

/**
 * Runs a short-lived container of an image once, with its values and folders, and gives what its report reads of it.
 */
final readonly class ShortLivedContainerRunner
{
    public function __construct(private DockerService $docker) {}

    /**
     * What the report reads of the container, which is removed afterwards; the image is built from its Dockerfile, a path
     * from the project's root, when it changed.
     *
     * @template TReport
     *
     * @param  array<string, string>  $environment
     * @param  list<Mount>  $mounts
     * @param  Closure(Container): TReport  $report
     * @return TReport
     */
    public function run(string $image, string $dockerfile, array $environment, array $mounts, Closure $report): mixed
    {
        $this->docker->buildImage(new DockerImage($image, base_path($dockerfile)));

        $start = ContainerStart::shortLived($image, $environment, $mounts);

        return $this->docker->withTemporaryContainer($start, $report);
    }
}
