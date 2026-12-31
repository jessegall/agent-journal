<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The existing copy settings and the action that saves their next values.
 */
#[TypeScript]
final class ProjectCopySettingsData extends JournalData
{
    /**
     * @param  list<string>  $alsoSend
     * @param  PageActionData  $save
     * @param  PageActionData  $link
     * @param  list<CopyFolderData>  $folders
     * @param  Option<string>  $linkLine
     * @param  Option<string>  $prepareCommand
     */
    public function __construct(
        public readonly array $alsoSend,
        public readonly PageActionData $save,
        public readonly PageActionData $link,
        #[DataCollectionOf(CopyFolderData::class)]
        public readonly array $folders,
        public readonly Option $linkLine,
        public readonly Option $prepareCommand,
    ) {}
}
