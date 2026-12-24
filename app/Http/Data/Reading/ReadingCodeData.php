<?php

declare(strict_types=1);

namespace App\Http\Data\Reading;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One code example of a reading page: the name above it, the language it is coloured by, blank for none, and its text.
 */
#[TypeScript]
final class ReadingCodeData extends JournalData
{
    public function __construct(
        public readonly string $label,
        public readonly string $language,
        public readonly string $code,
    ) {}
}
