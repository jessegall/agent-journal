<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A line of a part of a shipped record, and whether the other side lacks it.
 */
#[TypeScript]
final class ShippedLineData extends JournalData
{
    public function __construct(
        public readonly string $text,
        public readonly bool $isDifferent,
    ) {}
}
