<?php

declare(strict_types=1);

namespace App\Engine\Parsing;

/**
 * One token of a source text, such as a shell line or a script.
 */
interface Token
{
    /**
     * The range of the source the token covers.
     */
    public function span(): SourceSpan;

    /**
     * Whether the parser reads this token; one such as a comment only sits in the source.
     */
    public function isSyntax(): bool;
}
