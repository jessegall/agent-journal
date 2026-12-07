<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Cards;

use Domain\Chat\Contracts\Docking\DockElement;
use Domain\Chat\Exceptions\DockCardInvalid;

/**
 * A docked source as its owner composed it: the header every card shows, the page it opens when the viewer may open
 * one, and one root element under the header. A card past the node or byte budget is marked to show only its summary.
 */
final readonly class DockCard
{
    public const int NODE_LIMIT = 128;

    public const int BYTE_LIMIT = 32 * 1024;

    private function __construct(
        public DockHeader $header,
        public DockElement $root,
        public DockDestination|null $open,
        public bool $isOverBudget,
    ) {}

    /**
     * A card whose elements stand one under another under its header.
     *
     * @throws DockCardInvalid
     */
    public static function ofElements(DockHeader $header, DockElement ...$elements): self
    {
        return self::named($header, Stack::root(...$elements));
    }

    /**
     * @throws DockCardInvalid
     */
    public static function named(DockHeader $header, DockElement $root, DockDestination|null $open = null): self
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
     * The same card, opening the place it shows when it is clicked.
     */
    public function opening(DockDestination|null $open = null): self
    {
        return clone ($this, ['open' => $open]);
    }

    /**
     * The elements under and including this one, refusing two siblings that share a key.
     */
    private static function checkedNodeCount(DockElement $element): int
    {
        $keys = [];
        $count = 1;

        foreach ($element->children() as $child) {
            if (self::hasDuplicateElementKey($keys, $child)) {
                throw DockCardInvalid::repeatedKey($child->key());
            }

            $keys[$child->key()] = true;
            $count += self::checkedNodeCount($child);
        }

        return $count;
    }

    /** @param  array<array-key, mixed>  $keys */
    private static function hasDuplicateElementKey(array $keys, \Domain\Chat\Contracts\Docking\DockElement $child): bool
    {
        return isset($keys[$child->key()]);
    }
}
