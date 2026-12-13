<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Instructions\Dtos\Instruction;
use Illuminate\Support\Number;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One piece of the text an agent reads, as the preview shows it: its key, where it comes from, its size and its text.
 */
#[TypeScript]
final class InstructionPreviewPieceData extends JournalData
{
    public function __construct(
        public readonly string $key,
        public readonly string $source,
        public readonly string $size,
        public readonly string $text,
    ) {}

    /**
     * The piece with where it comes from and its size.
     */
    public static function fromInstruction(Instruction $piece): self
    {
        return new self($piece->key, $piece->section->label(), Number::fileSize(strlen($piece->text)), $piece->text);
    }
}
