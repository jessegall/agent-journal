<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Plugins\Data\StagePluginReleaseData;
use Domain\Plugins\Dto\PluginUpdate;
use Domain\Plugins\Dto\StagedPackage;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginRelease;
use Illuminate\Filesystem\Filesystem;

/**
 * Stages the exact copy of a source and records it as a release, installing its plugin the first time. Nothing of it is
 * on yet.
 */
final readonly class ReleaseStager
{
    public function __construct(
        private PackageStager $stager,
        private PluginReleaseDisk $releases,
        private Filesystem $disk,
    ) {}

    /**
     * The release of the source; the one there is when the same copy was staged before.
     *
     * @param  StagePluginReleaseData  $source
     * @param  Actor  $actor
     * @param  Option<PluginUpdate>  $update
     * @return PluginRelease
     */
    public function stage(
        StagePluginReleaseData $source,
        Actor $actor,
        Option $update = new None(),
    ): PluginRelease {
        $staged = $this->stager->stage($source);
        $folder = $staged->package->folder;

        try {
            $digest = $staged->package->digest($this->disk);
            $release = $this->record($actor, $staged, $digest, $update);

            $this->releases->keep($folder, $digest);

            return $release;
        } finally {
            $this->releases->forget($folder);
        }
    }

    /**
     * Records the staged release, or refuses a check that has moved on.
     *
     * @param  Actor  $actor
     * @param  StagedPackage  $staged
     * @param  string  $digest
     * @param  Option<PluginUpdate>  $update
     * @return PluginRelease
     */
    private function record(
        Actor $actor,
        StagedPackage $staged,
        string $digest,
        Option $update = new None(),
    ): PluginRelease {
        $source = $staged->source;
        $package = $staged->package;

        foreach ($update as $checked) {
            $plugin = Plugin::query()->whereKey($checked->pluginId)->lockForUpdate()->option()
                ->getOrThrow(PluginRefused::revisionMoved());

            return $plugin->stageUpdate($checked, $staged, $digest);
        }

        $plugin = Plugin::query()->where('key', $package->manifest->key)->lockForUpdate()->first()
            ?? Plugin::install($actor, $package->manifest->key, $source->origin());

        return $plugin->stage($source, $package->manifest, $digest);
    }
}
