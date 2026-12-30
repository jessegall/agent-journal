<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One component as a card: its drawing, its name and its first sentence.
 */
#[TypeScript]
final class SystemCardData extends JournalData
{
    /**
     * @param  string  $name
     * @param  string  $href
     * @param  Option<string>  $summary
     * @param  Option<ScreenFrameData>  $frame
     * @param  Option<string>  $line
     */
    public function __construct(
        public readonly string $name,
        public readonly string $href,
        public readonly Option $summary,
        public readonly Option $frame,
        public readonly Option $line,
    ) {}
}
