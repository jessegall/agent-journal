<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Support;

use Domain\Plugins\Commands\StagePluginRelease\StagePluginReleaseCommand;
use Domain\Plugins\Data\StagePluginReleaseData;
use Domain\Plugins\Enums\PluginSourceType;
use Domain\Plugins\Resources\PluginReleaseResource;
use Domain\Plugins\Support\PluginPackage;
use Illuminate\Filesystem\Filesystem;

/**
 * Stages the package the journal ships as a release, in a test whose actor owns the journal, or prints it as a Git
 * container prints the files of a commit.
 */
trait StagesPluginReleases
{
    /**
     * The folder of the package the journal ships.
     */
    private const string SHIPPED_FOLDER = 'domain/Plugins/resources/packages/code-commandments';

    /**
     * The staged release of the shipped Code Commandments package.
     */
    private function stageShipped(): PluginReleaseResource
    {
        $source = StagePluginReleaseData::new(PluginSourceType::Shipped, 'code-commandments');

        return $this->dispatch(new StagePluginReleaseCommand($source));
    }

    /**
     * The lines the Git container prints for the shipped package's manifest and files, before its result.
     */
    private function printedShippedPackage(): string
    {
        $disk = new Filesystem();
        $folder = base_path(self::SHIPPED_FOLDER);
        $package = PluginPackage::of($folder, $disk);
        $printed = "commit\t0123456789abcdef0123456789abcdef01234567\n";

        foreach ([PluginPackage::MANIFEST, ...$package->manifest->files] as $path) {
            $bytes = base64_encode((string) $disk->get("{$folder}/{$path}"));
            $printed .= "file\t{$path}\t{$bytes}\n";
        }

        return $printed;
    }
}
