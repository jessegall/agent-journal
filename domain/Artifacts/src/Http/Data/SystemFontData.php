<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One font of a design system by its name.
 */
#[TypeScript]
final class SystemFontData extends JournalData
{
    public function __construct(
        public readonly string $name,
        public readonly string $family,
        public readonly string $stack,
        public readonly bool $hasFile,
    ) {}
}
