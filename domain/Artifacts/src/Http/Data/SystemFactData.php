<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One line of a short list: a name and what it is.
 */
#[TypeScript]
final class SystemFactData extends JournalData
{
    public function __construct(
        public readonly string $label,
        public readonly string $value,
        public readonly bool $isGood,
    ) {}
}
