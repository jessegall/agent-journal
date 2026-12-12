<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Lexing\Tokens;

use App\Engine\Shell\Parsing\Dtos\SourceSpan;

/**
 * One token of a shell line.
 */
interface Token
{
    /**
     * The range of the line the token covers.
     */
    public function span(): SourceSpan;

    /**
     * Whether the parser reads this token; a comment and a here document body only sit in the line.
     */
    public function isSyntax(): bool;
}
