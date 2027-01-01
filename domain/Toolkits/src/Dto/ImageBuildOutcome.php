<?php

declare(strict_types=1);

namespace Domain\Toolkits\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Toolkits\Data\ImageBuildFailureData;

/**
 * The outcome of one provider's build of a selection and the agents waiting for it.
 */
final class ImageBuildOutcome extends JournalDto
{
    /**
     * @param  string  $selectionDigest
     * @param  string  $provider
     * @param  list<string>  $actorIds
     * @param  Option<ImageBuildFailureData>  $failure
     */
    public function __construct(
        public readonly string $selectionDigest,
        public readonly string $provider,
        public readonly array $actorIds,
        public readonly Option $failure = new None(),
    ) {}
}
