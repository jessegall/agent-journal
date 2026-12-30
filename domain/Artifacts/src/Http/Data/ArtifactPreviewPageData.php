<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The screens a card shows side by side, out of how many there are.
 */
#[TypeScript]
final class ArtifactPreviewPageData extends JournalData
{
    /**
     * @param  int  $total
     * @param  list<ArtifactPreviewData>  $screens
     */
    public function __construct(
        public readonly int $total,
        #[DataCollectionOf(ArtifactPreviewData::class)]
        public readonly array $screens,
    ) {}
}
