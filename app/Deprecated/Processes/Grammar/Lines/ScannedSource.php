<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Lines;

use App\Deprecated\Processes\Grammar\Syntax\Token;
use App\Deprecated\Processes\Grammar\Lines\ShellSource;

/**
 * A source split into tokens, with its here-document bodies read; positions are relative to the source's own text.
 *
 * @deprecated
 */
final readonly class ScannedSource
{
    /**
     * @param  list<Token>  $tokens
     */
    public function __construct(public ShellSource $source, public array $tokens) {}
}
