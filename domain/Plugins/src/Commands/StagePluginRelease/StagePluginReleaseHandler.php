<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\StagePluginRelease;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginRelease;
use Domain\Plugins\Support\OwnerOnly;
use Domain\Plugins\Support\PackageStager;
use Illuminate\Filesystem\Filesystem;

/**
 * Stages the exact copy of the source and records it as a release, installing its plugin the first time.
 */
#[Handles(StagePluginReleaseCommand::class)]
final readonly class StagePluginReleaseHandler extends CommandHandler
{
    public function __construct(private PackageStager $stager, private Filesystem $disk) {}

    public function handle(StagePluginReleaseCommand $command, Actor $actor): PluginRelease
    {
        OwnerOnly::assert($actor);

        $staged = $this->stager->stage($command->data);
        $source = $staged->source;
        $package = $staged->package;
        $origin = "{$source->source->value}:{$source->location}";

        $plugin = Plugin::query()->where('key', $package->manifest->key)->lockForUpdate()->first()
            ?? Plugin::install($actor, $package->manifest->key, $origin);

        return $plugin->stage($source, $package->manifest, $package->digest($this->disk));
    }
}
