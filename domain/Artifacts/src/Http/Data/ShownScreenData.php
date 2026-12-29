<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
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
     */
    public function __construct(
        public readonly string $title,
        public readonly Option $frame,
        public readonly Option $line,
    ) {}
}
