<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Lexing\ArgumentValueReaders;

use App\Engine\Shell\Parsing\Dto\ArgumentValue;
use App\Engine\Shell\Parsing\Enums\ArgumentValueType;
use App\Engine\Shell\Parsing\Lexing\LexingCursor;
use Override;

/**
 * Reads an arithmetic expansion, from its $(( to its matching )).
 */
final readonly class ArithmeticExpansionReader implements ArgumentValueReader
{
    #[Override]
    public function reads(LexingCursor $cursor): bool
    {
        return $cursor->startsWith('$((');
    }

    #[Override]
    public function read(LexingCursor $cursor): ArgumentValue
    {
        $start = $cursor->position();

        $cursor->advance();

        $cursor->skipBracketed(
            '(',
            ')',
            $start,
            __('core.engine.shell.parsing.lexing.argument_value_readers.arithmetic_expansion.read.skip_bracketed'),
        );

        return $cursor->valueFrom($start, ArgumentValueType::Arithmetic);
    }
}
