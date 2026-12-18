<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Lexing\ArgumentValueReaders;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\Parsing\Dto\ArgumentValue;
use App\Engine\Shell\Parsing\Enums\ArgumentValueType;
use App\Engine\Shell\Parsing\Lexing\LexingCursor;
use Override;

/**
 * Reads a backslash and the character it makes plain; a backslash before a newline joins the lines.
 */
final readonly class EscapeReader implements ArgumentValueReader
{
    /**
     * The backslash an escape starts with, which stands for itself at the very end.
     */
    private const string BACKSLASH = '\\';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reads(LexingCursor $cursor): bool
    {
        return $cursor->isAt(self::BACKSLASH);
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
        $span = $cursor->spanFrom($start);

        return ArgumentValue::of(ArgumentValueType::Escape, $span, $text);
    }

    /**
     * The text an escaped character stands for: itself, none for a newline, and a backslash when the escape is the very
     * end.
     *
     * @param  Option<string>  $escaped
     * @return Option<string>
     */
    private function textOf(Option $escaped = new None()): Option
    {
        return $escaped->orElse(new Some(self::BACKSLASH))->reject(LexingCursor::NEWLINE);
    }
}
