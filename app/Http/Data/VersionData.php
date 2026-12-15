<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The version of the journal in the Updates section of the settings: where it stands, the version that runs, the
 * newest one of its branch, and Update now.
 */
#[TypeScript]
final class VersionData extends JournalData
{
    /**
     * @param  list<ReaderFieldData>  $fields  the state, the version that runs and the newest one
     * @param  PageActionData  $updateAction  Update now
     * @param  string|null  $lastLog  the last lines the last update printed; null before the first update
     * @param  string  $lastLogLabel
     */
    public function __construct(
        #[DataCollectionOf(ReaderFieldData::class)]
        public readonly array $fields,
        public readonly PageActionData $updateAction,
        public readonly string|null $lastLog,
        public readonly string $lastLogLabel,
    ) {}
}
