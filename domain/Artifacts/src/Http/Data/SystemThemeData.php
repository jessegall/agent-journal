<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A theme of a design system by its name in the files.
 */
#[TypeScript]
final class SystemThemeData extends JournalData
{
    public function __construct(
        public readonly string $id,
        public readonly string $label,
        public readonly string $ground,
        public readonly string $ink,
    ) {}
}
