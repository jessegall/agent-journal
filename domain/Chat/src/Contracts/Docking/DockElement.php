<?php

declare(strict_types=1);

namespace Domain\Chat\Contracts\Docking;

use Domain\Chat\Enums\ElementType;

/**
 * One element of a dock card: a container that holds other elements in order, or a leaf. Its key is stable among its
 * siblings, so a fold or the focus survives a refresh.
 *
 * @deprecated
 */
interface DockElement
{
    /**
     * The key the element is found under within its card.
     */
    public function key(): string;

    /**
     * The kind of element, which notifies the frontend how to draw it.
     */
    public function type(): ElementType;

    /**
     * @return list<DockElement>
     */
    public function children(): array;
}
