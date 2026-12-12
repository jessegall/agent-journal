<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Lexing\ArgumentValueReaders;

use App\Engine\Shell\Parsing\Dtos\ArgumentValue;
use App\Engine\Shell\Parsing\Enums\ArgumentValueType;
use App\Engine\Shell\Parsing\Lexing\LexingCursor;
use Override;

/**
 * Reads a process substitution, <(commands) or >(commands), with the tokens of the commands it runs.
 */
final readonly class ProcessSubstitutionReader implements ArgumentValueReader
{
    #[Override]
    public function reads(LexingCursor $cursor): bool
    {
        return $cursor->startsProcessSubstitution();
    }

    #[Override]
    public function read(LexingCursor $cursor): ArgumentValue
    {
        return $cursor->readSubstitution(ArgumentValueType::ProcessSubstitution);
    }
}
