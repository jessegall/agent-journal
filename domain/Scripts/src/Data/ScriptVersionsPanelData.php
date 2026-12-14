<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Versions panel of a script: every version, newest first, and where Turn back to this saves one again.
 */
#[TypeScript]
final class ScriptVersionsPanelData extends JournalData
{
    /**
     * @param  string  $title
     * @param  string  $turnBackLabel
     * @param  string  $currentLabel
     * @param  string  $updateHref  where a version is saved again as the newest
     * @param  string  $currentSource  the text that runs now, which a turn back starts from
     * @param  list<ScriptVersionData>  $versions
     */
    public function __construct(
        public readonly string $title,
        public readonly string $turnBackLabel,
        public readonly string $currentLabel,
        public readonly string $updateHref,
        public readonly string $currentSource,
        #[DataCollectionOf(ScriptVersionData::class)]
        public readonly array $versions,
    ) {}
}
