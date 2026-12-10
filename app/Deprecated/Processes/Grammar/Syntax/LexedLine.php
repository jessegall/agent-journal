<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Syntax;

use App\Deprecated\Processes\Grammar\Dtos\TreeDiagnostic;
use App\Deprecated\Shell\Enums\ParseOutcome;

/**
 * The tokens of one shell line, or why it could not be read: an unfinished quote, substitution or here-document is
 * Invalid, a line past the analysis limits is LimitExceeded, and in both cases the diagnostic names the position.
 *
 * @deprecated
 */
final readonly class LexedLine
{
    /**
     * @param  list<Token>  $tokens
     */
    public function __construct(
        public ParseOutcome $outcome,
        public array $tokens,
        public TreeDiagnostic|null $diagnostic = null,
    ) {}
}
