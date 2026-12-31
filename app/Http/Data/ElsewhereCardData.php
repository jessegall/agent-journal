<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The card of a chat that works outside your own terminal.
 */
#[TypeScript]
final class ElsewhereCardData extends JournalData
{
    public function __construct(
        public readonly string $label,
        public readonly string $line,
    ) {}
}
