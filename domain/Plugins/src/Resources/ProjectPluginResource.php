<?php

declare(strict_types=1);

namespace Domain\Plugins\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Plugins\Enums\CheckRuns;
use Domain\Plugins\Enums\ProjectPluginState;
use Domain\Plugins\Models\Plugin;
use Illuminate\Support\Carbon;

/**
 * A plugin chosen for one project.
 */
#[Generated('resource-shapes')]
final class ProjectPluginResource extends JournalResource
{
    /**
     * @param  array<array-key, mixed>  $settings
     * @param  array<array-key, mixed>  $permissions
     * @param  Option<string>  $previousReleaseId
     * @param  array<array-key, mixed>  $previousSettings
     * @param  array<array-key, mixed>  $previousPermissions
     * @param  array<array-key, mixed>  $eligiblePaths
     * @param  Option<PluginResource>  $root
     */
    public function __construct(
        public readonly string $id,
        public readonly string $pluginId,
        public readonly string $releaseId,
        public readonly string $projectId,
        public readonly string $checkoutId,
        public readonly ProjectPluginState $state,
        public readonly int $grantRevision,
        public readonly array $settings,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly array $permissions,
        public readonly bool $managersMayUpdate,
        public readonly Option $previousReleaseId,
        public readonly array $previousSettings,
        public readonly array $previousPermissions,
        public readonly array $eligiblePaths,
        public readonly CheckRuns $checkRuns,
        #[RelatedResourceOf(Plugin::class)]
        public readonly Option $root,
    ) {}
}
