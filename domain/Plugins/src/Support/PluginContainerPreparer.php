<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Dto\MountSource;
use App\Engine\Docker\Dto\ShortLivedContainer;
use App\Engine\Docker\Dto\VolumeInspection;
use Illuminate\Contracts\Cache\Repository;

/**
 * Gives a container of a plugin the user it runs as, after making the volumes it writes in that user's.
 */
final readonly class PluginContainerPreparer
{
    /**
     * The user and group every container of a plugin runs as, whatever its image names.
     */
    private const string USER = '10001:10001';

    private const int SECONDS_LIMIT = 300;

    public function __construct(
        private DockerService $docker,
        private ShortLivedContainerRunner $containers,
        private Repository $cache,
    ) {}

    /**
     * The start as the plugin's user, which can write in each of the volumes.
     */
    public function prepared(ContainerStart $start, MountSource ...$writtenVolumes): ContainerStart
    {
        foreach ($writtenVolumes as $volume) {
            $this->giveToPluginUser($volume->name);
        }

        return $start->asUser(self::USER);
    }

    /**
     * Mounts a volume once where its image has a folder of the user: Docker gives an empty volume that folder's owner,
     * and leaves one with files as it is.
     */
    private function giveToPluginUser(string $name): void
    {
        $key = "plugins.volume-owned:{$name}";

        $isGiven = $this->docker->inspectVolume($name)
            ->filter(fn (VolumeInspection $volume): bool => $this->cache->get($key) === $volume->createdAt)
            ->isDefined();

        if ($isGiven) {
            return;
        }

        $mount = MountSource::of($name)->mountAt('/snapshots', false);

        $start = ContainerStart::shortLived(SnapshotVolume::IMAGE, new EnvironmentVariableBag(), [$mount])
            ->withoutNetwork();

        $container = new ShortLivedContainer($start, self::SECONDS_LIMIT)->builtFrom(SnapshotVolume::DOCKERFILE);

        if (! $this->containers->run($container)->hasExitedWith(0)) {
            return;
        }

        foreach ($this->docker->inspectVolume($name) as $volume) {
            $this->cache->forever($key, $volume->createdAt);
        }
    }
}
