<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Dto\MountSource;
use App\Engine\Docker\Dto\ShortLivedContainer;
use Illuminate\Support\Str;

/**
 * The folders in the private volume that hold the copies of projects made for checks, reached through a container
 * without a network.
 */
final readonly class SnapshotVolume
{
    /**
     * The small image whose folder at /snapshots belongs to the agents' own user.
     */
    public const string IMAGE = 'journal-plugin-kept';

    public const string DOCKERFILE = 'domain/Plugins/resources/kept/Dockerfile';

    private const int SECONDS_LIMIT = 300;

    public function __construct(private ShortLivedContainerRunner $containers) {}

    /**
     * The name of each folder; none when the volume could not be read.
     *
     * @return list<string>
     */
    public function names(): array
    {
        return $this->namesAfter(new EnvironmentVariableBag());
    }

    /**
     * Removes the folders with the names.
     *
     * @param  list<string>  $names
     */
    public function remove(array $names): void
    {
        $this->namesAfter(new EnvironmentVariableBag()->with('REMOVE', implode("\n", $names)));
    }

    /**
     * Writes the text in the file at the path of the folder, in place of what stood there; whether it could.
     */
    public function write(string $folder, string $path, string $text): bool
    {
        $values = new EnvironmentVariableBag()
            ->with('WRITE', "{$folder}/{$path}")
            ->with('TEXT', base64_encode($text));

        return $this->resultWith($values)->hasExitedWith(0);
    }

    /**
     * The names of the folders that are left once the script ran with the values.
     *
     * @param  EnvironmentVariableBag  $values
     * @return list<string>
     */
    private function namesAfter(EnvironmentVariableBag $values): array
    {
        $result = $this->resultWith($values);

        if (! $result->hasExitedWith(0)) {
            return [];
        }

        return array_values(array_filter(explode("\n", trim($result->output)), Str::isUlid(...)));
    }

    /**
     * How the script ended on the volume with the values.
     */
    private function resultWith(EnvironmentVariableBag $values): ContainerResult
    {
        $snapshots = MountSource::of(CheckoutSnapshotter::VOLUME)->mountAt('/snapshots', false);
        $start = ContainerStart::shortLived(self::IMAGE, $values, [$snapshots])->withoutNetwork();
        $container = new ShortLivedContainer($start, self::SECONDS_LIMIT)->builtFrom(self::DOCKERFILE);

        return $this->containers->run($container);
    }
}
