<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Instructions\Dtos\Instruction;
use App\Engine\Instructions\Enums\InstructionSection;
use Illuminate\Support\Number;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One piece of the text an agent reads, as the preview shows it: its key, where it comes from, its size and its text.
 */
#[TypeScript]
final class InstructionPreviewPieceData extends JournalData
{
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly string $source,
        public readonly string $size,
        public readonly string $text,
        public readonly bool $isProjectFile,
        public readonly PageActionData|Optional $action = new Optional(),
    ) {}

    /**
     * The same piece with an action on it, such as Edit.
     */
    public function withAction(PageActionData $action): self
    {
        return clone ($this, ['action' => $action]);
    }

    /**
     * The piece with where it comes from and its size.
     */
    public static function fromInstruction(Instruction $piece): self
    {
        $size = Number::fileSize(strlen($piece->text));
        $isProjectFile = $piece->section->is(InstructionSection::Project);

        return new self(
            $piece->key,
            $piece->label(),
            $piece->section->label(),
            $size,
            $piece->text,
            $isProjectFile,
        );
    }
}
