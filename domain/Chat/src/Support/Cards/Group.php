<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Cards;

use Domain\Chat\Contracts\Docking\DockElement;
use Domain\Chat\Enums\ElementType;

/**
 * Elements shown together under a label.
 *
 * @deprecated
 */
final readonly class Group implements DockElement
{
    /**
     * @var list<DockElement>
     */
    public array $children;

    public function __construct(public string $key, public string $label, DockElement ...$children)
    {
        ElementKey::assertGiven($key, ElementType::Group);

        $this->children = array_values($children);
    }

    public function key(): string
    {
        return $this->key;
    }

    public function type(): ElementType
    {
        return ElementType::Group;
    }

    public function children(): array
    {
        return $this->children;
    }
}
