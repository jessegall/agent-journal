<?php

declare(strict_types=1);

namespace Domain\Toolkits\Resources;

use App\Engine\Data\JournalResource;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Pages\Contracts\CreatedAddress;
use App\Http\Pages\Contracts\CreatedNotice;
use Domain\Toolkits\Data\EntryDefinitionData;
use Domain\Toolkits\Enums\EntryOrigin;
use Domain\Toolkits\Enums\EntryType;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Override;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A catalogue entry as it is sent out: who it is, its version and a short summary, never its definition.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class ToolkitEntryResource extends JournalResource implements CreatedAddress, CreatedNotice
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
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<string>  $archivedAt
     * @param  Option<ToolkitRevisionResource>  $latestRevision
     * @param  Collection<int, ToolkitRevisionResource>  $revisions
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $key,
        public readonly EntryType $type,
        public readonly EntryOrigin $origin,
        public readonly string $name,
        public readonly int $version,
        public readonly EntryDefinitionData $definition,
        public readonly string $words,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly Option $archivedAt = new None(),
        public readonly Option $latestRevision = new None(),
        #[DataCollectionOf(ToolkitRevisionResource::class)]
        public readonly Collection $revisions = new Collection(),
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
}
