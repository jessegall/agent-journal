<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Dto\MountSource;
use Illuminate\Support\Str;

/**
 * The folders in the private volume that hold the copies of projects made for checks, reached through a container
 * without a network.
 */
final readonly class SnapshotVolume
{
    private const string IMAGE = 'journal-plugin-kept';

    private const string DOCKERFILE = 'domain/Plugins/resources/kept/Dockerfile';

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
     * The names of the folders that are left once the script ran with the values.
     *
     * @param  EnvironmentVariableBag  $values
     * @return list<string>
     */
    private function namesAfter(EnvironmentVariableBag $values): array
    {
        $result = $this->containers->resultWithoutNetwork(self::IMAGE, self::DOCKERFILE, $values, [
            MountSource::of(CheckoutSnapshotter::VOLUME)->mountAt('/snapshots', false),
        ], self::SECONDS_LIMIT);

        if (! $result->hasExitedWith(0)) {
            return [];
        }

        return array_values(array_filter(explode("\n", trim($result->output)), Str::isUlid(...)));
    }
}
