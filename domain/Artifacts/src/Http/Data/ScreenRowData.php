<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One row of screens, with the title and note the agent gave it.
 */
#[TypeScript]
final class ScreenRowData extends JournalData
{
    /**
     * @param  Option<string>  $title
     * @param  Option<string>  $note
     * @param  list<ArtifactPreviewData>  $screens
     */
    public function __construct(
        public readonly Option $title,
        public readonly Option $note,
        #[DataCollectionOf(ArtifactPreviewData::class)]
        public readonly array $screens,
    ) {}
}
