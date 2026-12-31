<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What one extension's page shows about the version that runs.
 */
#[TypeScript]
final class ExtensionDetailData extends JournalData
{
    /**
     * @param  ExtensionFrameData  $frame
     * @param  Option<DomainSwitchData>  $switch  none for one the journal does not run
     * @param  ExtensionActionsData  $actions
     * @param  Option<string>  $notice  how the last removal failed, or that it is switched off from outside
     * @param  Option<string>  $switchWord  whether it is on or off
     * @param  Option<string>  $openHref  its first page; none for one without a page in the menu, or that is off
     * @param  string  $openLabel
     * @param  Option<string>  $installedLine
     * @param  string  $dataTitle
     * @param  string  $dataLine  the rows of its tables and the room they take
     * @param  string  $uninstallName
     * @param  string  $uninstallLine
     * @param  bool  $isInstalled
     * @param  Option<ExtensionSetupRowData>  $setup  none for one without a setup that runs
     * @param  Option<ExtensionRunData>  $run  the removal under way or failed, shown in place of the rest
     * @param  string  $listHref  where the user is once it is gone
     * @param  Option<string>  $goneNotice  that the data is deleted, once it is
     * @param  string  $copyLabel
     * @param  Option<string>  $newLine  that a newer version is there, or that the repository could not be read
     * @param  Option<ExtensionUpdateData>  $update  none without a newer version
     * @param  Option<PageActionData>  $lookNow  none for one that is not installed
     */
    public function __construct(
        public readonly ExtensionFrameData $frame,
        public readonly Option $switch,
        public readonly ExtensionActionsData $actions,
        public readonly Option $notice,
        public readonly Option $switchWord,
        public readonly Option $openHref,
        public readonly string $openLabel,
        public readonly Option $installedLine,
        public readonly string $dataTitle,
        public readonly string $dataLine,
        public readonly string $uninstallName,
        public readonly string $uninstallLine,
        public readonly bool $isInstalled,
        public readonly Option $setup,
        public readonly Option $run,
        public readonly string $listHref,
        public readonly Option $goneNotice,
        public readonly string $copyLabel,
        public readonly Option $newLine,
        public readonly Option $update,
        public readonly Option $lookNow,
    ) {}
}
