<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One named measure, such as a corner or a space.
 */
#[TypeScript]
final class SystemMeasureData extends JournalData
{
    public function __construct(
        public readonly string $name,
        public readonly string $value,
    ) {}
}
