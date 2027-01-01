<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Docker\Contracts\KeptImageSource;
use App\Engine\Domains\QueryPlans\Attributes\ReadsWholeTable;
use Domain\Plugins\Dto\PluginManifest;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginRelease;
use Override;

/**
 * Names the images the releases of the installed plugins run their checks and tools in.
 */
#[ReadsWholeTable('a clean-up every hour of the releases of the installed plugins, which are few', ['plugin_releases'])]
final readonly class PluginImageSource implements KeptImageSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function keptImages(): array
    {
        $images = [];

        foreach (PluginRelease::queryUnder(Plugin::query())->inPartsById() as $release) {
            foreach (PluginManifest::of($release->manifest)->checkImageName() as $image) {
                $images[] = $image;
            }
        }

        return array_values(array_unique($images));
    }
}
