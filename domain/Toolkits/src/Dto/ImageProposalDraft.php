<?php

declare(strict_types=1);

namespace Domain\Toolkits\Dto;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Toolkits\Data\CustomToolData;

/**
 * A proposed tool beside what it was proposed against.
 */
final readonly class ImageProposalDraft
{
    /**
     * @param  string  $imageId
     * @param  CustomToolData  $tool
     * @param  string  $reason
     * @param  string  $digest  of the image's toolkits with their versions and of the tool
     * @param  bool  $isStored  whether the lines stand in the catalogue already, so approving saves nothing
     * @param  Option<string>  $approvedLines  the lines of the version in use; none for a new tool
     */
    public function __construct(
        public string $imageId,
        public CustomToolData $tool,
        public string $reason,
        public string $digest,
        public bool $isStored = false,
        public Option $approvedLines = new None(),
    ) {}
}
