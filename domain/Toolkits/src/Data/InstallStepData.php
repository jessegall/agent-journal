<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;
use Domain\Toolkits\Contracts\EntryDefinition;
use Domain\Toolkits\Dto\EntryLink;
use Override;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Present;

/**
 * An install step that puts files into an image: the steps it needs first, the platforms it runs on, the one source it
 * comes from, the digest of its reviewed recipe and the locked inputs it takes.
 */
final class InstallStepData extends JournalData implements EntryDefinition
{
    /**
     * @param  list<EntryReferenceData>  $requires
     * @param  list<string>  $platforms  such as linux/amd64
     * @param  string  $source  where the step was reviewed: shipped with the journal, or a checked archive
     * @param  string  $recipeDigest
     * @param  array<string, mixed>  $inputs
     */
    public function __construct(
        #[Present, DataCollectionOf(EntryReferenceData::class)]
        public readonly array $requires,
        public readonly array $platforms,
        public readonly string $source,
        public readonly string $recipeDigest,
        #[Present]
        public readonly array $inputs,
    ) {}

    #[Override]
    public function links(): array
    {
        return array_map(EntryLink::step(...), $this->requires);
    }
}
