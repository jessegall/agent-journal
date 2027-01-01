<?php

declare(strict_types=1);

namespace Domain\Toolkits\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Toolkits\Enums\ImageProposalStatus;
use Domain\Toolkits\Models\ToolkitImage;
use Illuminate\Support\Carbon;

/**
 * A tool of Dockerfile lines an agent wants in an image as others read it.
 */
#[Generated('resource-shapes')]
final class ToolkitImageProposalResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  string  $imageId
     * @param  string  $name
     * @param  Option<string>  $toolkitKey
     * @param  string  $lines
     * @param  string  $check
     * @param  string  $reason
     * @param  Option<string>  $approvedLines
     * @param  string  $digest
     * @param  ImageProposalStatus  $status
     * @param  Option<string>  $answer
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  bool  $isStored
     * @param  Option<ToolkitImageResource>  $image
     */
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly string $imageId,
        public readonly string $name,
        public readonly Option $toolkitKey,
        public readonly string $lines,
        public readonly string $check,
        public readonly string $reason,
        public readonly Option $approvedLines,
        public readonly string $digest,
        public readonly ImageProposalStatus $status,
        public readonly Option $answer,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly bool $isStored,
        #[RelatedResourceOf(ToolkitImage::class)]
        public readonly Option $image,
    ) {}
}
