<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Lexing\ArgumentValueReaders;

use App\Engine\Shell\Parsing\Dtos\ArgumentValue;
use App\Engine\Shell\Parsing\Enums\ArgumentValueType;
use App\Engine\Shell\Parsing\Lexing\LexingCursor;
use Override;

/**
 * Reads a backslash and the character it makes plain; a backslash before a newline joins the lines.
 */
final readonly class EscapeReader implements ArgumentValueReader
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reads(LexingCursor $cursor): bool
    {
        return $cursor->peek() === '\\';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(LexingCursor $cursor): ArgumentValue
    {
        $start = $cursor->position();
        $escaped = $cursor->peek(1);

        $cursor->advance(2);

        $text = $this->textOf($escaped);

        return ArgumentValue::from([
            'type' => ArgumentValueType::Escape,
            'span' => $cursor->spanFrom($start),
            'text' => $text,
        ]);
    }

    /**
     * The text an escaped character stands for: itself, nothing for a newline, a backslash at the very end.
     */
    private function textOf(string $escaped): string
    {
        return match ($escaped) {
            "\n" => '',
            '' => '\\',
            default => $escaped,
        };
    }
}
