<?php

declare(strict_types=1);

namespace Domain\Plugins\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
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
     * @param  list<string>  $paths
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     */
    public function __construct(
        public readonly string $id,
        public readonly string $pluginId,
        public readonly string $projectId,
        public readonly string $taskId,
        public readonly array $paths,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
    ) {}
}
