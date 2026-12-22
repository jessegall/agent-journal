<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One group of the catalogue, such as Languages, with its toolkits by name.
 */
#[TypeScript]
final class CatalogueGroupData extends JournalData
{
    /**
     * @param  string  $label
     * @param  list<ImageToolkitData>  $toolkits
     */
    public function __construct(
        public readonly string $label,
        #[DataCollectionOf(ImageToolkitData::class)]
        public readonly array $toolkits,
    ) {}
}
