<?php

declare(strict_types=1);

namespace Domain\Scripts\Runs;

use Domain\Scripts\Nodes\BlockNode;
use Domain\Scripts\Nodes\StoreNode;

/**
 * A block of a saved script, with the script's id, the id of the actor who owns it and its stores, as a run holds it.
 */
final readonly class CachedBlock
{
    /**
     * @param  string  $scriptId
     * @param  string  $ownerId
     * @param  list<StoreNode>  $stores
     * @param  BlockNode  $block
     */
    public function __construct(
        public string $scriptId,
        public string $ownerId,
        public array $stores,
        public BlockNode $block,
    ) {}
}
