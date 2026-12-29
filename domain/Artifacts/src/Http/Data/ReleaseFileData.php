<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One frozen file of a copy under review: its frame, at the size who gets the link sees it, and its own bytes.
 */
#[TypeScript]
final class ReleaseFileData extends JournalData
{
    public function __construct(
        public readonly int $position,
        public readonly string $caption,
        public readonly ScreenFrameData $frame,
        public readonly string $fileHref,
    ) {}
}
