<?php

declare(strict_types=1);

namespace Domain\Chat\Contracts\Docking;

use Domain\Chat\Dtos\DockDefinition;

/**
 * The types that dock with a plain fallback card when no owner registered a card of their own.
 *
 * @deprecated
 */
interface FallbackDockFinder
{
    /**
     * Whether a fallback dock is defined for records of the type.
     */
    public function covers(string $type): bool;

    /**
     * The fallback dock for records of the type.
     */
    public function definition(string $type): DockDefinition;
}
