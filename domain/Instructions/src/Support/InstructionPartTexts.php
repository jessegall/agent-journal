<?php

declare(strict_types=1);

namespace Domain\Instructions\Support;

use App\Engine\Instructions\Dto\Instruction;
use App\Http\Pages\Contracts\ShippedPartTexts;
use Illuminate\Support\Str;
use Override;

/**
 * The text of a shipped instruction as its page shows it, under the title.
 */
final readonly class InstructionPartTexts implements ShippedPartTexts
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function shownAs(string $part, string $value): string
    {
        $text = ltrim($value);

        if (! str_starts_with($text, Instruction::TITLE)) {
            return rtrim($text);
        }

        return trim(Str::after($text, "\n"));
    }
}
