<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Fixtures\Docking;

use Domain\Chat\Contracts\Docking\DockElement;
use Domain\Chat\Enums\ElementType;

/**
 * A element the element map does not know, standing for a card whose tree cannot be written.
 */
final readonly class UnmappedElement implements DockElement
{
    public function key(): string
    {
        return 'unmapped';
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
