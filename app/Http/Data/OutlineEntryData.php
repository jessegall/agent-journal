<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One heading of a text in its outline: its level, its words and the id of its place in the text.
 */
#[TypeScript]
final class OutlineEntryData extends JournalData
{
    public function __construct(
        public readonly int $level,
        public readonly string $text,
        public readonly string $anchor,
    ) {}
}
