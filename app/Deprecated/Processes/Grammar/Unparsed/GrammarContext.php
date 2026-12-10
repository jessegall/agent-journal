<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar\Unparsed;

use App\Deprecated\Processes\Grammar\Lines\ShellSource;
use App\Deprecated\Processes\Grammar\Syntax\TreeDraft;
use App\Deprecated\Support\Syntax\TokenCursor;

/**
 * What every grammar pipe of one source reads with: the source, its token cursor and the draft the nodes go into.
 *
 * @deprecated
 */
final readonly class GrammarContext
{
    public TreeDraft $draft;

    public function __construct(public ShellSource $source, public TokenCursor $cursor)
    {
        $this->draft = $source->draft;
    }
}
