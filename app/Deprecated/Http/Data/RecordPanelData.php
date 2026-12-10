<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A record a page opens in a side panel instead of leaving the page: its record type, its key and the panel's label.
 *
 * @deprecated
 */
#[TypeScript]
final class RecordPanelData extends Data
{
    public function __construct(
        public readonly string $recordType,
        public readonly string $recordKey,
        public readonly string $label,
    ) {}
}
