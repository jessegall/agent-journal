<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A word of the script language with one line of help, such as SEND or IS EMPTY.
 */
#[TypeScript]
final class ScriptWordData extends JournalData
{
    public function __construct(
        public readonly string $words,
        public readonly string $help,
    ) {}
}
