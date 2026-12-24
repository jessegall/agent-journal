<?php

declare(strict_types=1);

namespace Domain\Scripts\Runs;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Scripts\Data\CompiledScriptData;
use Domain\Scripts\Nodes\BlockNode;

/**
 * The newest version of a saved script, compiled, with its name and the id of the actor the script belongs to.
 */
final readonly class CachedScript
{
    /**
     * @param  string  $scriptId
     * @param  string  $name
     * @param  string  $revisionId
     * @param  string  $ownerId
     * @param  CompiledScriptData  $compiled
     * @param  Option<string>  $binding  its record as type:id; none for a script of everybody
     * @param  Option<string>  $onlyActorId  the one actor it runs for until a user approves it; none once approved
     */
    public function __construct(
        public string $scriptId,
        public string $name,
        public string $revisionId,
        public string $ownerId,
        public CompiledScriptData $compiled,
        public Option $binding = new None(),
        public Option $onlyActorId = new None(),
    ) {}

    /**
     * The blocks of the script that run for the trigger.
     *
     * @param  string  $trigger
     * @return list<CachedBlock>
     */
    public function blocksOf(string $trigger): array
    {
        return array_map($this->cachedOf(...), $this->compiled->blocksOf($trigger));
    }

    /**
     * The block as a run holds it.
     */
    private function cachedOf(BlockNode $block): CachedBlock
    {
        return new CachedBlock(
            $this->scriptId,
            $this->name,
            $this->ownerId,
            $this->compiled->stores,
            $block,
            $this->binding,
            $this->onlyActorId,
        );
    }
}
