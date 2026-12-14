<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Engine\Data\JournalData;
use Domain\Scripts\Language\ScriptFix;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An edit the editor makes with one press to put a problem right.
 */
#[TypeScript]
final class ScriptFixData extends JournalData
{
    public function __construct(
        public readonly string $label,
        public readonly int $line,
        public readonly int $column,
        public readonly int $length,
        public readonly string $text,
    ) {}

    /**
     * The edit the fix makes.
     */
    public static function fromScriptFix(ScriptFix $fix): self
    {
        return new self($fix->label, $fix->line, $fix->column, $fix->length, $fix->text);
    }
}
