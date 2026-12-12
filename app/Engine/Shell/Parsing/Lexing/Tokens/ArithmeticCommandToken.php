<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Lexing\Tokens;

use App\Engine\Shell\Parsing\Dtos\SourceSpan;
use Spatie\LaravelData\Dto;

/**
 * An arithmetic command, from its (( to its matching )).
 */
final class ArithmeticCommandToken extends Dto implements Token
{
    public function __construct(
        public readonly SourceSpan $sourceSpan,
    ) {}

    public function span(): SourceSpan
    {
        return $this->sourceSpan;
    }

    public function isSyntax(): bool
    {
        return true;
    }
}
