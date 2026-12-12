<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Lexing\Tokens;

use App\Engine\Shell\Parsing\Dtos\Argument;
use App\Engine\Shell\Parsing\Dtos\SourceSpan;
use Spatie\LaravelData\Dto;

/**
 * An argument of a shell line.
 */
final class ArgumentToken extends Dto implements Token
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
