<?php

declare(strict_types=1);

namespace Domain\Plugins\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Plugins\Models\Plugin;
use Illuminate\Support\Carbon;

/**
 * A task that was made of findings in a project, with the files it is about.
 */
#[Generated('resource-shapes')]
final class FindingTaskResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $pluginId
     * @param  string  $projectId
     * @param  string  $taskId
     * @param  array<array-key, mixed>  $paths
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<PluginResource>  $root
     */
    public function __construct(
        public readonly string $id,
        public readonly string $pluginId,
        public readonly string $projectId,
        public readonly string $taskId,
        public readonly array $paths,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        #[RelatedResourceOf(Plugin::class)]
        public readonly Option $root,
    ) {}
}
