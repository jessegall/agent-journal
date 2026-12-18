<?php

declare(strict_types=1);

namespace Domain\Toolkits\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Toolkits\Data\ToolkitManifestData;
use Domain\Toolkits\Models\ToolkitSelection;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * One Save of a profile's choice as it is sent out: its number, the profile's name then and its digest, never its
 * manifest.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class ToolkitChoiceResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $toolkitSelectionId
     * @param  string  $actorId
     * @param  int  $number
     * @param  string  $profileName
     * @param  ToolkitManifestData  $manifest
     * @param  string  $digest
     * @param  Option<int>  $restoredFrom
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<ToolkitSelectionResource>  $root
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $toolkitSelectionId,
        public readonly string $actorId,
        public readonly int $number,
        public readonly string $profileName,
        public readonly ToolkitManifestData $manifest,
        public readonly string $digest,
        public readonly Option $restoredFrom,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        #[RelatedResourceOf(ToolkitSelection::class)]
        public readonly Option $root,
    ) {}
}
