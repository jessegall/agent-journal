<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Lexing\Dtos;

use App\Engine\Shell\Parsing\Enums\ShellDialect;
use App\Engine\Shell\Parsing\Lexing\Tokens\Token;
use Spatie\LaravelData\Dto;

/**
 * A shell line read into its tokens, comments and here document bodies included.
 */
final class LexedSource extends Dto
{
    /**
     * @param  list<Token>  $tokens
     */
    public function __construct(
        public readonly string $source,
        public readonly ShellDialect $dialect,
        public readonly array $tokens,
    ) {}
}
