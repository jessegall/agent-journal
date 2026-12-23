<?php

declare(strict_types=1);

namespace Domain\Toolkits\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Toolkits\Models\ToolkitImage;
use Illuminate\Support\Carbon;

/**
 * The image an agent was started on.
 */
#[Generated('resource-shapes')]
final class ToolkitImageChoiceResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $toolkitImageId
     * @param  string  $actorId
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<ToolkitImageResource>  $root
     */
    public function __construct(
        public readonly string $id,
        public readonly string $toolkitImageId,
        public readonly string $actorId,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        #[RelatedResourceOf(ToolkitImage::class)]
        public readonly Option $root,
    ) {}
}
