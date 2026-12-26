<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\StagePluginRelease;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Plugins\Dto\StagedPackage;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginRelease;
use Domain\Plugins\Support\OwnerOnly;
use Domain\Plugins\Support\PackageStager;
use Domain\Plugins\Support\PluginReleaseDisk;
use Illuminate\Filesystem\Filesystem;

/**
 * Stages the exact copy of the source and records it as a release, installing its plugin the first time.
 */
#[Handles(StagePluginReleaseCommand::class)]
final readonly class StagePluginReleaseHandler extends CommandHandler
{
    public function __construct(
        private PackageStager $stager,
        private PluginReleaseDisk $releases,
        private Filesystem $disk,
    ) {}

    public function handle(StagePluginReleaseCommand $command, Actor $actor): PluginRelease
    {
        OwnerOnly::assert($actor);

        $staged = $this->stager->stage($command->data);
        $folder = $staged->package->folder;

        try {
            $digest = $staged->package->digest($this->disk);
            $release = $this->record($command, $actor, $staged, $digest);

            $this->releases->keep($folder, $digest);

            return $release;
        } finally {
            $this->releases->forget($folder);
        }
    }

    /**
     * Records the staged release, or refuses a check that has moved on.
     */
    private function record(
        StagePluginReleaseCommand $command,
        Actor $actor,
        StagedPackage $staged,
        string $digest,
    ): PluginRelease {
        $source = $staged->source;
        $package = $staged->package;
        $origin = "{$source->source->value}:{$source->location}";

        foreach ($command->update as $update) {
            $plugin = Plugin::query()->whereKey($update->pluginId)->lockForUpdate()->option()
                ->getOrThrow(PluginRefused::revisionMoved());

            return $plugin->stageUpdate($update, $staged, $digest);
        }

        $plugin = Plugin::query()->where('key', $package->manifest->key)->lockForUpdate()->first()
            ?? Plugin::install($actor, $package->manifest->key, $origin);

        return $plugin->stage($source, $package->manifest, $digest);
    }
}
