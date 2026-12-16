<?php

declare(strict_types=1);

namespace Domain\Toolkits\Resources;

use App\Engine\Data\JournalResource;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * One Save of a profile's choice as it is sent out: its number, the profile's name then and its digest, never its
 * manifest.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class ToolkitChoiceResource extends JournalResource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly int $number,
        public readonly string $profileName,
        public readonly string $digest,
    ) {}
}
