<?php

declare(strict_types=1);

namespace App\Engine\Shell\Lines\Lexing\ArgumentValueReaders;

use App\Engine\Shell\Lines\ArgumentValue;
use App\Engine\Shell\Lines\Enums\ArgumentValueType;
use App\Engine\Shell\Lines\Lexing\LexingCursor;

/**
 * Reads an arithmetic expansion, from its $(( to its matching )).
 */
final readonly class ArithmeticExpansionReader implements ArgumentValueReader
{
    public function reads(LexingCursor $cursor): bool
    {
        return $cursor->startsWith('$((');
    }

    public function read(LexingCursor $cursor): ArgumentValue
    {
        $start = $cursor->position();
        $cursor->advance();
        $cursor->skipBracketed('(', ')', $start, 'The arithmetic opened here is never closed.');

        return $cursor->valueFrom($start, ArgumentValueType::Arithmetic);
    }
}
