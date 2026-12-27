<?php

declare(strict_types=1);

namespace Domain\Plugins\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\ProjectPlugin;
use Illuminate\Support\Carbon;

/**
 * The dashboard of a plugin for one project, without its pages.
 */
#[Generated('resource-shapes')]
final class PluginDashboardResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $pluginId
     * @param  string  $projectPluginId
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<ProjectPluginResource>  $projectPlugin
     * @param  Option<PluginResource>  $root
     */
    public function __construct(
        public readonly string $id,
        public readonly string $pluginId,
        public readonly string $projectPluginId,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        #[RelatedResourceOf(ProjectPlugin::class)]
        public readonly Option $projectPlugin,
        #[RelatedResourceOf(Plugin::class)]
        public readonly Option $root,
    ) {}
}
