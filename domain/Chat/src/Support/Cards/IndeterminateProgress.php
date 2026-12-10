<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Cards;

use Domain\Chat\Contracts\Docking\DockElement;
use Domain\Chat\Enums\ElementType;

/**
 * Progress whose total is unknown, shown by its label and no invented percentage.
 *
 * @deprecated
 */
final readonly class IndeterminateProgress implements DockElement
{
    public function __construct(public string $key, public string $label)
    {
        ElementKey::assertGiven($key, ElementType::IndeterminateProgress);
    }

    public function key(): string
    {
        return $this->key;
    }

    public function type(): ElementType
    {
        return ElementType::IndeterminateProgress;
    }

    public function children(): array
    {
        return [];
    }
}
