<?php

declare(strict_types=1);

namespace Domain\Scripts\Runs;

use Domain\Scripts\Nodes\BlockNode;

/**
 * A block of a saved script, with the id of the actor who owns the script, as a run holds it.
 */
final readonly class CachedBlock
{
    public function __construct(public string $ownerId, public BlockNode $block) {}
}
