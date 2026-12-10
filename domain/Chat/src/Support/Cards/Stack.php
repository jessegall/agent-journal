<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Cards;

use Domain\Chat\Contracts\Docking\DockElement;
use Domain\Chat\Enums\ElementType;

/**
 * Elements shown one under another, in order.
 *
 * @deprecated
 */
final readonly class Stack implements DockElement
{
    /**
     * @var list<DockElement>
     */
    public array $children;

    public function __construct(public string $key, DockElement ...$children)
    {
        ElementKey::assertGiven($key, ElementType::Stack);

        $this->children = array_values($children);
    }

    public static function of(string $key, DockElement ...$children): self
    {
        return new self($key, ...$children);
    }

    /**
     * The stack at the root of a card.
     */
    public static function root(DockElement ...$children): self
    {
        return new self('root', ...$children);
    }

    public function key(): string
    {
        return $this->key;
    }

    public function type(): ElementType
    {
        return ElementType::Stack;
    }

    public function children(): array
    {
        return $this->children;
    }
}
