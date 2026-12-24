<?php

declare(strict_types=1);

namespace Domain\Plugins\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use Domain\Plugins\Enums\PluginStatus;
use Illuminate\Support\Carbon;

/**
 * A plugin of the journal, as other domains read it.
 */
#[Generated('resource-shapes')]
final class PluginResource extends JournalResource
{
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly string $key,
        public readonly string $source,
        public readonly PluginStatus $status,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
    ) {}
}
