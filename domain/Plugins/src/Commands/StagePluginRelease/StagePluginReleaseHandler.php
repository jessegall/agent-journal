<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\StagePluginRelease;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginRelease;
use Domain\Plugins\Support\OwnerOnly;
use Domain\Plugins\Support\PluginPackage;
use Illuminate\Filesystem\Filesystem;

/**
 * Checks the shipped package and stages its exact copy, installing its plugin the first time.
 */
#[Handles(StagePluginReleaseCommand::class)]
final readonly class StagePluginReleaseHandler extends CommandHandler
{
    /**
     * The folder of the packages the journal ships, one folder per key.
     */
    private const string PACKAGES_FOLDER = __DIR__.'/../../../resources/packages';

    public function __construct(private Filesystem $disk) {}

    public function handle(StagePluginReleaseCommand $command, Actor $actor): PluginRelease
    {
        OwnerOnly::assert($actor);

        $folder = self::PACKAGES_FOLDER.'/'.$command->packageKey;

        $isShipped = preg_match('/^[a-z0-9-]+$/', $command->packageKey) === 1
            && $this->disk->isFile("{$folder}/manifest.json");

        if (! $isShipped) {
            throw PluginRefused::unknownPackage($command->packageKey);
        }

        $package = PluginPackage::of($folder, $this->disk);
        $plugin = Plugin::query()->where('key', $package->key())->lockForUpdate()->first()
            ?? Plugin::install($actor, $package->key(), "built-in:{$command->packageKey}");

        return $plugin->stage($package, $package->digest($this->disk));
    }
}
