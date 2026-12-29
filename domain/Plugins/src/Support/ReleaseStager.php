<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Closure;
use Domain\Plugins\Data\StagePluginReleaseData;
use Domain\Plugins\Dto\PluginUpdate;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginRelease;
use Illuminate\Contracts\Queue\Queue;
use Illuminate\Database\DatabaseManager;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Container\Attributes\Scoped;

/**
 * Records the staged files of a source as a release, installing its plugin the first time. Nothing of it is on yet.
 */
#[Scoped]
final readonly class ReleaseStager
{
    public function __construct(
        private PackageStager $stager,
        private PluginReleaseDisk $releases,
        private Filesystem $disk,
        private Queue $queue,
        private DatabaseManager $database,
    ) {}

    /**
     * The files of the source the closure gives, to be fetched before the transaction.
     *
     * @param  Closure(): Option<StagePluginReleaseData>  $source
     * @return StagedPluginFiles
     */
    public function filesOf(Closure $source): StagedPluginFiles
    {
        return new StagedPluginFiles(
            $this->stager,
            $this->releases,
            $this->disk,
            $this->queue,
            $this->database->connection(),
            $source,
        );
    }

    /**
     * The files of the source for an owner of the journal; refused for anyone else.
     *
     * @param  Actor  $actor
     * @param  Closure(): Option<StagePluginReleaseData>  $source
     * @return StagedPluginFiles
     */
    public function filesForOwner(Actor $actor, Closure $source): StagedPluginFiles
    {
        OwnerOnly::assert($actor);

        return $this->filesOf($source);
    }

    /**
     * The release of the staged files, the one there is when the same copy was staged before; refuses a check that has
     * moved on.
     *
     * @param  StagedPluginFiles  $files
     * @param  Actor  $actor
     * @param  Option<PluginUpdate>  $update
     * @return PluginRelease
     */
    public function record(StagedPluginFiles $files, Actor $actor, Option $update = new None()): PluginRelease
    {
        $release = $files->take();
        $source = $release->staged->source;
        $package = $release->staged->package;

        foreach ($update as $checked) {
            $plugin = Plugin::query()->whereKey($checked->pluginId)->option()
                ->getOrThrow(PluginRefused::revisionMoved());

            return $plugin->stageUpdate($checked, $release->staged, $release->digest);
        }

        $plugin = Plugin::query()->where('key', $package->manifest->key)->first()
            ?? Plugin::install($actor, $package->manifest->key, $source->origin());

        return $plugin->stage($source, $package->manifest, $release->digest);
    }
}
