<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Lexing\Dtos;

use App\Engine\Data\JournalDto;
use App\Engine\Parsing\Token;
use App\Engine\Shell\Parsing\Enums\ShellDialect;

/**
 * A shell line read into its tokens, comments and here document bodies included.
 */
final class LexedSource extends JournalDto
{
    /**
     * @param  string  $source
     * @param  ShellDialect  $dialect
     * @param  list<Token>  $tokens
     */
    public function __construct(
        public readonly string $source,
        public readonly ShellDialect $dialect,
        public readonly array $tokens,
    ) {}
}
