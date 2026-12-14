<?php

declare(strict_types=1);

namespace Domain\Scripts\Runs;

use Domain\Scripts\Nodes\BlockNode;
use Domain\Scripts\Nodes\StoreNode;

/**
 * A block of a saved script, with the script's id and name, the id of the actor who owns it and its stores, as a run
 * holds it.
 */
final readonly class CachedBlock
{
    /**
     * @param  string  $scriptId
     * @param  string  $scriptName
     * @param  string  $revisionId  the revision the block comes from
     * @param  int  $index  the place of the block among the blocks of its trigger
     * @param  string  $ownerId
     * @param  list<StoreNode>  $stores
     * @param  BlockNode  $block
     */
    public function __construct(
        public string $scriptId,
        public string $scriptName,
        public string $revisionId,
        public int $index,
        public string $ownerId,
        public array $stores,
        public BlockNode $block,
    ) {}
}
