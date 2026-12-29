<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The source of a version: its files, the text of the open one, and what its screens leave out.
 */
#[TypeScript]
final class ArtifactSourceData extends JournalData
{
    /**
     * @param  list<SourceFileData>  $files
     * @param  Option<string>  $code  the text of the open file; none for a file that is no text
     * @param  Option<string>  $language
     * @param  Option<string>  $note  what stands in place of, or below, the text
     * @param  list<string>  $leftOut
     */
    public function __construct(
        #[DataCollectionOf(SourceFileData::class)]
        public readonly array $files,
        public readonly Option $code,
        public readonly Option $language,
        public readonly Option $note,
        public readonly array $leftOut,
    ) {}
}
