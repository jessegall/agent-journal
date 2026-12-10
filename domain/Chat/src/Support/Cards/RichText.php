<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Cards;

use Domain\Chat\Contracts\Docking\DockElement;
use Domain\Chat\Enums\ElementType;

/**
 * A longer text the journal's safe Markdown renderer turned into HTML, such as the skill a mark names, scrolling
 * within its height.
 *
 * @deprecated
 */
final readonly class RichText implements DockElement
{
    public function __construct(public string $key, public string $html)
    {
        ElementKey::assertGiven($key, ElementType::RichText);
    }

    public function key(): string
    {
        return $this->key;
    }

    public function type(): ElementType
    {
        return ElementType::RichText;
    }

    public function children(): array
    {
        return [];
    }
}
