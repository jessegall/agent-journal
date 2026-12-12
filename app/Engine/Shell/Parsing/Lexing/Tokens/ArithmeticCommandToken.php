<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Lexing\Tokens;

use App\Engine\Data\JournalDto;
use App\Engine\Parsing\SourceSpan;
use App\Engine\Parsing\Token;
use Override;

/**
 * An arithmetic command, from its (( to its matching )).
 */
final class ArithmeticCommandToken extends JournalDto implements Token
{
    public function __construct(
        public readonly SourceSpan $sourceSpan,
    ) {}

    #[Override]
    public function span(): SourceSpan
    {
        return $this->sourceSpan;
    }

    #[Override]
    public function isSyntax(): bool
    {
        return true;
    }
}
