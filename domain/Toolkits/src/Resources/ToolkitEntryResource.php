<?php

declare(strict_types=1);

namespace Domain\Toolkits\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use App\Http\Pages\Contracts\CreatedAddress;
use App\Http\Pages\Contracts\CreatedNotice;
use App\Http\Pages\Contracts\CreatedReference;
use Domain\Toolkits\Data\EntryDefinitionData;
use Domain\Toolkits\Data\EntryReferenceData;
use Domain\Toolkits\Enums\EntryOrigin;
use Domain\Toolkits\Enums\EntryType;
use Domain\Toolkits\Models\ToolkitRevision;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Override;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A catalogue entry as it is sent out: who it is, its version and a short summary, never its definition.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class ToolkitEntryResource extends JournalResource implements CreatedAddress, CreatedNotice, CreatedReference
{
    /**
     * @param  string  $id
     * @param  string  $key
     * @param  EntryType  $type
     * @param  EntryOrigin  $origin
     * @param  string  $name
     * @param  int  $version
     * @param  EntryDefinitionData  $definition
     * @param  string  $words
     * @param  Option<string>  $archivedAt
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<ToolkitRevisionResource>  $latestRevision
     * @param  Collection<int, ToolkitRevisionResource>  $revisions
     */
    public function __construct(
        public readonly string $id,
        public readonly string $key,
        public readonly EntryType $type,
        public readonly EntryOrigin $origin,
        public readonly string $name,
        public readonly int $version,
        public readonly EntryDefinitionData $definition,
        public readonly string $words,
        public readonly Option $archivedAt,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        #[RelatedResourceOf(ToolkitRevision::class)]
        public readonly Option $latestRevision,
        #[RelatedResourceOf(ToolkitRevision::class)]
        #[DataCollectionOf(ToolkitRevisionResource::class)]
        public readonly Collection $revisions,
    ) {}

    #[Override]
    public function createdNotice(): string
    {
        return __('toolkits.resource.created_notice', ['name' => $this->name]);
    }

    #[Override]
    public function createdAddress(): string
    {
        return route('toolkits.show', $this->id);
    }

    /**
     * The version of the entry a toolkit holds.
     */
    #[Override]
    public function createdReference(): string
    {
        return new EntryReferenceData($this->key, $this->version)->pin();
    }
}
