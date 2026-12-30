<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A component drawn in one theme.
 */
#[TypeScript]
final class SystemThemeFrameData extends JournalData
{
    /**
     * @param  string  $id
     * @param  string  $label
     * @param  Option<ScreenFrameData>  $frame
     * @param  Option<string>  $line
     */
    public function __construct(
        public readonly string $id,
        public readonly string $label,
        public readonly Option $frame,
        public readonly Option $line,
    ) {}
}
