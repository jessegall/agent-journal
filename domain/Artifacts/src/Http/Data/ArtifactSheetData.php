<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The screens of a version: the open one, its neighbours, or every one in its rows.
 */
#[TypeScript]
final class ArtifactSheetData extends JournalData
{
    /**
     * @param  int  $total  how many screens the version has
     * @param  int  $position  the number of the open screen, from 1
     * @param  Option<ShownScreenData>  $screen  none in the rows, and for a version without screens
     * @param  Option<string>  $previousHref
     * @param  Option<string>  $nextHref
     * @param  list<ScreenRowData>  $rows  empty while a screen is open
     * @param  Option<string>  $allScreensHref  to every screen, or from there back; none for fewer than two
     * @param  Option<string>  $inProgress  who works on an artifact without a version, as a line
     * @param  Option<CarbonImmutable>  $playFinishedAt  when the file to play was made, or found impossible to make
     */
    public function __construct(
        public readonly int $total,
        public readonly int $position,
        public readonly Option $screen,
        public readonly Option $previousHref,
        public readonly Option $nextHref,
        #[DataCollectionOf(ScreenRowData::class)]
        public readonly array $rows,
        public readonly Option $allScreensHref,
        public readonly Option $inProgress,
        #[LiteralTypeScriptType('string | null')]
        public readonly Option $playFinishedAt,
    ) {}
}
