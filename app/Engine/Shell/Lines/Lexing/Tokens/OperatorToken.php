<?php

declare(strict_types=1);

namespace App\Engine\Shell\Lines\Lexing\Tokens;

use App\Engine\Shell\Lines\Enums\Operator;
use App\Engine\Shell\Lines\SourceSpan;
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
