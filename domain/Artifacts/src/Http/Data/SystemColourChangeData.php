<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A colour that has another value now.
 */
#[TypeScript]
final class SystemColourChangeData extends JournalData
{
    public function __construct(
        public readonly string $name,
        public readonly string $before,
        public readonly string $after,
    ) {}
}
