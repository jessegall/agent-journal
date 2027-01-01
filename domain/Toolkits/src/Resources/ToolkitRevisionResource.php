<?php

declare(strict_types=1);

namespace Domain\Toolkits\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Toolkits\Data\EntryDefinitionData;
use Domain\Toolkits\Models\ToolkitEntry;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A revision of a catalogue entry as it is sent out: its number, its name and the digest of its definition.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class ToolkitRevisionResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $toolkitEntryId
     * @param  Option<string>  $actorId
     * @param  int  $number
     * @param  string  $name
     * @param  EntryDefinitionData  $definition
     * @param  string  $digest
     * @param  list<string>  $reachableKeys
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<ToolkitEntryResource>  $root
     */
    public function __construct(
        public readonly string $id,
        public readonly string $toolkitEntryId,
        public readonly Option $actorId,
        public readonly int $number,
        public readonly string $name,
        public readonly EntryDefinitionData $definition,
        public readonly string $digest,
        public readonly array $reachableKeys,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        #[RelatedResourceOf(ToolkitEntry::class)]
        public readonly Option $root,
    ) {}
}
