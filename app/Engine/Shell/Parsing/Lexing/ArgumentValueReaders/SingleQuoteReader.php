<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Lexing\ArgumentValueReaders;

use App\Engine\Options\Option;
use App\Engine\Shell\Parsing\Dto\ArgumentValue;
use App\Engine\Shell\Parsing\Enums\ArgumentValueType;
use App\Engine\Shell\Parsing\Lexing\LexingCursor;
use Override;

/**
 * Reads a single quoted range, '...', where nothing expands, or $'...', where backslashes escape.
 */
final readonly class SingleQuoteReader implements ArgumentValueReader
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reads(LexingCursor $cursor): bool
    {
        return $cursor->isAt("'") || $cursor->startsWith("\$'");
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(LexingCursor $cursor): ArgumentValue
    {
        $start = $cursor->position();
        $hasEscapes = $cursor->isAt('$');
        $text = $this->readQuotedText($cursor, $hasEscapes, $start);
        $span = $cursor->spanFrom($start);

        return ArgumentValue::of(ArgumentValueType::SingleQuoted, $span, Option::fromValue($text));
    }

    /**
     * Reads past the quotes and gives the text between them.
     */
    private function readQuotedText(LexingCursor $cursor, bool $hasEscapes, int $start): string
    {
        $opening = $hasEscapes ? 2 : 1;

        $cursor->advance($opening);

        $textStart = $cursor->position();

        $cursor->skipToClosing(
            "'",
            $hasEscapes,
            $start,
            __('core.engine.shell.parsing.lexing.argument_value_readers.single_quote.read_quoted_text.skip_to_closing'),
        );

        $text = substr($cursor->source, $textStart, $cursor->position() - $textStart);

        $cursor->advance();

        return $text;
    }
}
