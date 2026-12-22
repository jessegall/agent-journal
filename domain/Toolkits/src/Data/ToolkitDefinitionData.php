<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;
use Domain\Toolkits\Contracts\EntryDefinition;
use Domain\Toolkits\Dto\EntryCopy;
use Domain\Toolkits\Dto\EntryLink;
use Domain\Toolkits\Enums\EntryType;
use Domain\Toolkits\Enums\ToolkitGroup;
use Override;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Present;

/**
 * What a kit holds: the tools it offers and the kits it includes, each pinned at a version, and the group the catalogue
 * shows it in.
 */
final class ToolkitDefinitionData extends JournalData implements EntryDefinition
{
    /**
     * @param  list<EntryReferenceData>  $tools
     * @param  list<EntryReferenceData>  $includes
     * @param  ToolkitGroup  $group
     */
    public function __construct(
        #[Present]
        #[DataCollectionOf(EntryReferenceData::class)]
        public readonly array $tools,
        #[Present]
        #[DataCollectionOf(EntryReferenceData::class)]
        public readonly array $includes,
        public readonly ToolkitGroup $group = ToolkitGroup::Custom,
    ) {}

    #[Override]
    public function links(): array
    {
        $toolkits = array_map(EntryLink::toolkit(...), $this->includes);
        $tools = array_map(EntryLink::tool(...), $this->tools);

        return [...$toolkits, ...$tools];
    }

    #[Override]
    public function entryType(): EntryType
    {
        return EntryType::Toolkit;
    }

    #[Override]
    public function copied(string $fromKey, EntryCopy $copy): self
    {
        return $this;
    }

    #[Override]
    public function availablePrograms(): array
    {
        return [];
    }
}
