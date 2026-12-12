<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Lexing\ArgumentValueReaders;

use App\Engine\Shell\Parsing\Dtos\ArgumentValue;
use App\Engine\Shell\Parsing\Enums\ArgumentValueType;
use App\Engine\Shell\Parsing\Lexing\LexingCursor;

/**
 * Reads a command substitution, $(commands), with the tokens of the commands it runs.
 */
final readonly class CommandSubstitutionReader implements ArgumentValueReader
{
    public function reads(LexingCursor $cursor): bool
    {
        return $cursor->startsWith('$(') && ! $cursor->startsWith('$((');
    }

    public function read(LexingCursor $cursor): ArgumentValue
    {
        return $cursor->readSubstitution(ArgumentValueType::CommandSubstitution);
    }
}
