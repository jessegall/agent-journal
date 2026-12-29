<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What one extension's page shows about the version that runs.
 */
#[TypeScript]
final class ExtensionDetailData extends JournalData
{
    /**
     * @param  string  $versionTitle
     * @param  Option<string>  $version  none while no version runs
     * @param  string  $from
     * @param  string  $addsLabel
     * @param  string  $addsSummary
     * @param  list<ExtensionAddsData>  $adds
     * @param  string  $showLabel
     * @param  string  $hideLabel
     * @param  Option<DomainSwitchData>  $switch  none for one the journal does not run
     * @param  ExtensionActionsData  $actions
     * @param  Option<string>  $notice  how the last removal failed, or that it is switched off from outside
     * @param  Option<string>  $switchWord  whether it is on or off
     * @param  string  $dataTitle
     * @param  string  $dataLine  the rows of its tables
     * @param  Option<string>  $sizeLine  none for one without tables
     * @param  string  $uninstallName
     * @param  string  $uninstallLine
     * @param  bool  $isInstalled
     * @param  Option<ExtensionSetupRowData>  $setup  none for one without a setup that runs
     * @param  Option<ExtensionRunData>  $run  the removal under way or failed, shown in place of the rest
     * @param  string  $listHref  where the user is once it is gone
     * @param  Option<string>  $goneNotice  that the data is deleted, once it is
     * @param  string  $copyLabel
     */
    public function __construct(
        public readonly string $versionTitle,
        public readonly Option $version,
        public readonly string $from,
        public readonly string $addsLabel,
        public readonly string $addsSummary,
        #[DataCollectionOf(ExtensionAddsData::class)]
        public readonly array $adds,
        public readonly string $showLabel,
        public readonly string $hideLabel,
        public readonly Option $switch,
        public readonly ExtensionActionsData $actions,
        public readonly Option $notice,
        public readonly Option $switchWord,
        public readonly string $dataTitle,
        public readonly string $dataLine,
        public readonly Option $sizeLine,
        public readonly string $uninstallName,
        public readonly string $uninstallLine,
        public readonly bool $isInstalled,
        public readonly Option $setup,
        public readonly Option $run,
        public readonly string $listHref,
        public readonly Option $goneNotice,
        public readonly string $copyLabel,
    ) {}
}
