<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Lexing\Tokens;

use App\Engine\Data\JournalDto;
use App\Engine\Parsing\SourceSpan;
use App\Engine\Parsing\Token;
use App\Engine\Shell\Parsing\Dtos\Argument;

/**
 * An argument of a shell line.
 */
final class ArgumentToken extends JournalDto implements Token
{
    public function __construct(
        public readonly Argument $argument,
    ) {}

    public function span(): SourceSpan
    {
        return $this->argument->span;
    }

    public function isSyntax(): bool
    {
        return true;
    }
}
