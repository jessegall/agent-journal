<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Nodes;

use Domain\Scripts\Language\Lexing\SourcePositionData;

/**
 * One node of a parsed script, with where it was written.
 */
interface Node
{
    /**
     * Where the node begins in the script.
     */
    public SourcePositionData $position { get; }
}
