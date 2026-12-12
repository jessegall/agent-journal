<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Lexing\Tokens;

use App\Engine\Shell\Parsing\Dtos\SourceSpan;
use App\Engine\Shell\Parsing\Enums\Operator;
use Spatie\LaravelData\Dto;

/**
 * A control operator of a shell line.
 */
final class OperatorToken extends Dto implements Token
{
    public function __construct(
        public readonly Operator $operator,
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
