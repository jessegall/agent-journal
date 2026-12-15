<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Updates panel of the settings: where the version stands, the version that runs, the newest one of its branch,
 * and Update now.
 */
#[TypeScript]
final class VersionPanelData extends JournalData
{
    /**
     * @param  string  $title
     * @param  list<ReaderFieldData>  $fields  the state, the version that runs and the newest one
     * @param  PageActionData  $updateAction  Update now
     */
    public function __construct(
        public readonly string $title,
        #[DataCollectionOf(ReaderFieldData::class)]
        public readonly array $fields,
        public readonly PageActionData $updateAction,
    ) {}
}
