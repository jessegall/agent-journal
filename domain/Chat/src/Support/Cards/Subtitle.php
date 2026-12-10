<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Cards;

use Domain\Chat\Contracts\Docking\DockElement;
use Domain\Chat\Enums\ElementType;

/**
 * Secondary text under a heading.
 *
 * @deprecated
 */
final readonly class Subtitle implements DockElement
{
    public function __construct(public string $key, public string $text)
    {
        ElementKey::assertGiven($key, ElementType::Subtitle);
    }

    public function key(): string
    {
        return $this->key;
    }

    public function type(): ElementType
    {
        return ElementType::Subtitle;
    }

    public function children(): array
    {
        return [];
    }
}
