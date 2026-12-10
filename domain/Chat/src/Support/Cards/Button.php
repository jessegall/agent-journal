<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Cards;

use Domain\Chat\Contracts\Docking\DockElement;
use Domain\Chat\Enums\ElementType;
use Domain\Chat\Enums\Emphasis;

/**
 * A button that opens a page its owner declared; the page checks the viewer's access again as it opens.
 *
 * @deprecated
 */
final readonly class Button implements DockElement
{
    public function __construct(
        public string $key,
        public string $label,
        public Emphasis $emphasis,
        public DockDestination $target,
    ) {
        ElementKey::assertGiven($key, ElementType::Button);
    }

    public function key(): string
    {
        return $this->key;
    }

    public function type(): ElementType
    {
        return ElementType::Button;
    }

    public function children(): array
    {
        return [];
    }
}
