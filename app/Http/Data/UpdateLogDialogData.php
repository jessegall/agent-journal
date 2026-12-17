<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The texts of the dialog that shows what the last update printed: the button that opens it, its title, the line while
 * it reads the log, and Close.
 */
#[TypeScript]
final class UpdateLogDialogData extends JournalData
{
    public function __construct(
        public readonly string $openLabel,
        public readonly string $title,
        public readonly string $readingText,
        public readonly string $closeLabel,
    ) {}
}
