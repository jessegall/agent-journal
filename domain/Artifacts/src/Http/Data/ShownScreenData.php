<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The screen that is open: its frame, or the line that stands in its place.
 */
#[TypeScript]
final class ShownScreenData extends JournalData
{
    /**
     * @param  string  $title
     * @param  Option<ScreenFrameData>  $frame
     * @param  Option<string>  $line
     * @param  Option<PageActionData>  $tryAgain  none unless the screen was given up
     * @param  Option<string>  $inProgress  who works on it, as a line
     */
    public function __construct(
        public readonly string $title,
        public readonly Option $frame,
        public readonly Option $line,
        public readonly Option $tryAgain,
        public readonly Option $inProgress,
    ) {}
}
