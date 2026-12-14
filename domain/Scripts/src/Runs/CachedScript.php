<?php

declare(strict_types=1);

namespace Domain\Scripts\Runs;

use Domain\Scripts\Data\CompiledScriptData;
use Domain\Scripts\Nodes\BlockNode;

/**
 * The newest version of a saved script, compiled, with its name and the id of the actor who owns the script.
 */
final readonly class CachedScript
{
    public function __construct(
        public string $scriptId,
        public string $name,
        public string $revisionId,
        public string $ownerId,
        public CompiledScriptData $compiled,
    ) {}

    /**
     * The blocks of the script that run for the trigger.
     *
     * @param  string  $trigger
     * @return list<CachedBlock>
     */
    public function blocksOf(string $trigger): array
    {
        $blocks = $this->compiled->blocksOf($trigger);
        $positions = array_keys($blocks);

        return array_map($this->cachedOf(...), $blocks, $positions);
    }

    /**
     * The block as a run holds it.
     */
    private function cachedOf(BlockNode $block, int $index): CachedBlock
    {
        return new CachedBlock(
            $this->scriptId,
            $this->name,
            $this->revisionId,
            $index,
            $this->ownerId,
            $this->compiled->stores,
            $block,
        );
    }
}
