<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the share dialog says while screens of the newest version are worked on.
 */
#[TypeScript]
final class ShareInProgressData extends JournalData
{
    /**
     * @param  string  $line  names those screens
     * @param  Option<int>  $finishedVersion  the last version published without a mark; none when there is none
     * @param  Option<PageActionData>  $shareFinished  starts a review of that version
     */
    public function __construct(
        public readonly string $line,
        public readonly Option $finishedVersion,
        #[WithCastAndTransformer(OptionCast::class, PageActionData::class)]
        public readonly Option $shareFinished,
    ) {}
}
