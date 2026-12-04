<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Cards;

use Domain\Chat\Contracts\Docking\DockPart;
use Domain\Chat\Exceptions\DockCardInvalid;

/**
 * A docked source as its owner composed it: the header every card shows, the page it opens when the viewer may open
 * one, and one root part under the header. A card past the node or byte budget is marked to show only its summary.
 */
final readonly class DockCard
{
    public const int NODE_LIMIT = 128;

    public const int BYTE_LIMIT = 32 * 1024;

    private function __construct(
        public DockHeader $header,
        public DockPart $root,
        public DockDestination|null $open,
        public bool $isOverBudget,
    ) {}

    /**
     * A card whose parts stand one under another under its header.
     *
     * @throws DockCardInvalid
     */
    public static function ofParts(DockHeader $header, DockPart ...$parts): self
    {
        return self::named($header, Stack::root(...$parts));
    }

    /**
     * @throws DockCardInvalid
     */
    public static function named(DockHeader $header, DockPart $root, DockDestination|null $open = null): self
    {
        $nodes = self::checkedNodeCount($root);

        $isOverBudget = $nodes > self::NODE_LIMIT || strlen((string) json_encode($root)) > self::BYTE_LIMIT;

        return new self(
            $header,
            $root,
            $open,
            $isOverBudget,
        );
    }

    /**
     * The parts under and including this one, refusing two siblings that share a key.
     */
    private static function checkedNodeCount(DockPart $part): int
    {
        $keys = [];
        $count = 1;

        foreach ($part->children() as $child) {
            if (isset($keys[$child->key()])) {
                throw DockCardInvalid::repeatedKey($child->key());
            }

            $keys[$child->key()] = true;
            $count += self::checkedNodeCount($child);
        }

        return $count;
    }
}
