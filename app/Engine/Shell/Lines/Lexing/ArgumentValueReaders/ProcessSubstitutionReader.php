<?php

declare(strict_types=1);

namespace App\Engine\Shell\Lines\Lexing\ArgumentValueReaders;

use App\Engine\Shell\Lines\ArgumentValue;
use App\Engine\Shell\Lines\Enums\ArgumentValueType;
use App\Engine\Shell\Lines\Lexing\LexingCursor;

/**
 * Reads a process substitution, <(commands) or >(commands), with the tokens of the commands it runs.
 */
final readonly class ProcessSubstitutionReader implements ArgumentValueReader
{
    public function reads(LexingCursor $cursor): bool
    {
        return $cursor->startsProcessSubstitution();
    }

    public function read(LexingCursor $cursor): ArgumentValue
    {
        return $cursor->readSubstitution(ArgumentValueType::ProcessSubstitution);
    }
}
