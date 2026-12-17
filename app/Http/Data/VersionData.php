<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The version of the journal in the Updates section of the settings: where it stands, the version that runs, the
 * newest one of its branch, Update now, and the way to what the last update printed.
 */
#[TypeScript]
final class VersionData extends JournalData
{
    /**
     * @param  list<ReaderFieldData>  $fields  the state, the version that runs and the newest one
     * @param  PageActionData  $updateAction  Update now
     * @param  Option<UpdateLogDialogData>  $logDialog  the dialog of the last update's log; none before the first update
     */
    public function __construct(
        #[DataCollectionOf(ReaderFieldData::class)]
        public readonly array $fields,
        public readonly PageActionData $updateAction,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $logDialog,
    ) {}
}
