<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One component or page of a design system, with its still screen.
 */
#[TypeScript]
final class SystemPartData extends JournalData
{
    /**
     * @param  string  $name
     * @param  string  $href
     * @param  Option<ScreenFrameData>  $frame
     * @param  Option<string>  $line  what stands in place of a screen that is not there
     */
    public function __construct(
        public readonly string $name,
        public readonly string $href,
        public readonly Option $frame,
        public readonly Option $line,
    ) {}
}
