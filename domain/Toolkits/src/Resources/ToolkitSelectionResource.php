<?php

declare(strict_types=1);

namespace Domain\Toolkits\Resources;

use App\Engine\Data\JournalResource;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * What a profile chose as it is sent out: whose it is and its versions, never its draft or keys.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class ToolkitSelectionResource extends JournalResource
{
    public function __construct(
        public readonly string $id,
        public readonly string $profileId,
        public readonly int $version,
        public readonly int $appliedVersion,
    ) {}
}
