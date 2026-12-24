<?php

declare(strict_types=1);

namespace Domain\Scripts\Runs;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Scripts\Nodes\BlockNode;
use Domain\Scripts\Nodes\StoreNode;

/**
 * A block of a saved script, with the script's id and name, the id of the actor it belongs to and its stores, as a run
 * holds it.
 */
final readonly class CachedBlock
{
    /**
     * @param  string  $scriptId
     * @param  string  $scriptName
     * @param  string  $ownerId
     * @param  list<StoreNode>  $stores
     * @param  BlockNode  $block
     * @param  Option<string>  $binding  its record as type:id; none for a script of everybody
     * @param  Option<string>  $onlyActorId  the one actor it runs for until a user approves it; none once approved
     */
    public function __construct(
        public string $scriptId,
        public string $scriptName,
        public string $ownerId,
        public array $stores,
        public BlockNode $block,
        public Option $binding = new None(),
        public Option $onlyActorId = new None(),
    ) {}

    /**
     * Whether the block may run for the actor: anyone once a user approved its script, and until then its writer alone.
     */
    public function isOpenTo(Actor $actor): bool
    {
        return $this->onlyActorId->filterNot(static fn (string $id): bool => $id === $actor->actorId())->isEmpty();
    }
}
