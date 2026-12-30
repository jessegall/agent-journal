<?php

declare(strict_types=1);

namespace Domain\Plugins\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Docker\Dto\MountSource;
use App\Engine\Docker\NamedVolumeRemover;
use Domain\Plugins\Support\PluginDataVolume;
use Domain\Plugins\Support\WholeProjectChecker;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Deletes what the checker remembers of a project that is gone.
 */
final class DeleteCheckMemory implements BusMessage, ShouldQueue
{
    public int $tries = 3;

    /**
     * The seconds before a next try, as a check that still runs holds the volume.
     */
    public int $backoff = 600;

    /**
     * @param  string  $projectId
     * @param  list<string>  $pluginKeys  the plugins whose folder in the project goes too
     */
    public function __construct(public readonly string $projectId, public readonly array $pluginKeys = []) {}

    /**
     * Deletes the volumes of the project; one that was never made is passed over.
     */
    public function handle(NamedVolumeRemover $volumes): void
    {
        $data = array_map(fn (string $key): MountSource => PluginDataVolume::of($this->projectId, $key), $this->pluginKeys);

        foreach ([WholeProjectChecker::memoryOf($this->projectId), ...$data] as $source) {
            $volumes->remove($source->name);
        }
    }
}
