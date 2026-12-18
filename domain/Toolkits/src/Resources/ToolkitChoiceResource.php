<?php

declare(strict_types=1);

namespace Domain\Toolkits\Resources;

use App\Engine\Data\JournalResource;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Toolkits\Data\ToolkitManifestData;
use Illuminate\Support\Carbon;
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
    /**
     * @param  string  $id
     * @param  string  $toolkitSelectionId
     * @param  int  $number
     * @param  string  $profileName
     * @param  ToolkitManifestData  $manifest
     * @param  string  $digest
     * @param  string  $actorId
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<int>  $restoredFrom
     * @param  Option<ToolkitSelectionResource>  $root
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $toolkitSelectionId,
        public readonly int $number,
        public readonly string $profileName,
        public readonly ToolkitManifestData $manifest,
        public readonly string $digest,
        public readonly string $actorId,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly Option $restoredFrom = new None(),
        public readonly Option $root = new None(),
    ) {}
}
