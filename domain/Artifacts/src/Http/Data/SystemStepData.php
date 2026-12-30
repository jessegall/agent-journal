<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One size of text of a design system.
 */
#[TypeScript]
final class SystemStepData extends JournalData
{
    /**
     * @param  string  $name
     * @param  string  $size
     * @param  int  $weight
     * @param  bool  $isMono
     * @param  Option<string>  $sample
     */
    public function __construct(
        public readonly string $name,
        public readonly string $size,
        public readonly int $weight,
        public readonly bool $isMono,
        public readonly Option $sample,
    ) {}
}
