<?php

declare(strict_types=1);

namespace Domain\Plugins\Resources;

use App\Engine\Records\JournalResource;
use App\Engine\Support\Attributes\Generated;
use Illuminate\Support\Carbon;

/**
 * The dashboard of a plugin for one project, without its pages.
 */
#[Generated('resource-shapes')]
final class PluginDashboardResource extends JournalResource
{
    public function __construct(
        public readonly string $id,
        public readonly string $pluginId,
        public readonly string $projectPluginId,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
    ) {}
}
