<?php

declare(strict_types=1);

namespace App\Http\Pages\Setups\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What stands around a step of an extension's setup: the path above it, the count of steps and the way to leave it.
 */
#[TypeScript]
final class ExtensionSetupFrameData extends JournalData
{
    /**
     * @param  string  $pathLabel
     * @param  string  $pathHref
     * @param  string  $here
     * @param  Option<string>  $stepWord
     * @param  string  $laterLabel
     */
    public function __construct(
        public readonly string $pathLabel,
        public readonly string $pathHref,
        public readonly string $here,
        public readonly Option $stepWord,
        public readonly string $laterLabel,
    ) {}
}
