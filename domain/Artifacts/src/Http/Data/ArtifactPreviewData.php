<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One small screen on a card: its name, its frame or the line in its place, and where it opens.
 */
#[TypeScript]
final class ArtifactPreviewData extends JournalData
{
    /**
     * @param  string  $title
     * @param  Option<ScreenFrameData>  $frame
     * @param  Option<string>  $line
     * @param  string  $href
     */
    public function __construct(
        public readonly string $title,
        public readonly Option $frame,
        public readonly Option $line,
        public readonly string $href,
    ) {}
}
