<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Cards;

use Domain\Chat\Contracts\Docking\DockElement;
use Domain\Chat\Enums\Alignment;
use Domain\Chat\Enums\ElementType;

/**
 * Elements shown side by side, wrapping on a small card, placed by the alignment.
 *
 * @deprecated
 */
final readonly class Inline implements DockElement
{
    /**
     * @var list<DockElement>
     */
    public array $children;

    public function __construct(public string $key, public Alignment $alignment, DockElement ...$children)
    {
        ElementKey::assertGiven($key, ElementType::Inline);

        $this->children = array_values($children);
    }

    public function key(): string
    {
        return $this->key;
    }

    public function type(): ElementType
    {
        return ElementType::Inline;
    }

    public function children(): array
    {
        return $this->children;
    }
}
