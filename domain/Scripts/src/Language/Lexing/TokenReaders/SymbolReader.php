<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Lexing\TokenReaders;

use App\Engine\Options\Option;
use Domain\Scripts\Language\Lexing\ScriptCursor;
use Domain\Scripts\Language\Lexing\ScriptToken;
use Domain\Scripts\Language\Lexing\ScriptTokenType;
use Override;

/**
 * Reads what compares two values, and the brackets and marks around the values of a command.
 */
final readonly class SymbolReader implements TokenReader
{
    /**
     * The symbols.
     */
    private const array SYMBOLS = [
        '>=',
        '<=',
        '>',
        '<',
        '=',
        '+',
        '(',
        ')',
        ',',
        ':',
    ];

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reads(ScriptCursor $cursor): bool
    {
        return $this->symbolAt($cursor)->isDefined();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(ScriptCursor $cursor): ScriptToken
    {
        $start = $cursor->position();

        foreach ($this->symbolAt($cursor) as $symbol) {
            $cursor->advance(strlen($symbol));
        }

        return $cursor->tokenFrom($start, ScriptTokenType::Symbol);
    }

    /**
     * The symbol at the cursor, or none.
     *
     * @param  ScriptCursor  $cursor
     * @return Option<string>
     */
    private function symbolAt(ScriptCursor $cursor): Option
    {
        return Option::fromValue(array_find(self::SYMBOLS, $cursor->startsWith(...)));
    }
}
