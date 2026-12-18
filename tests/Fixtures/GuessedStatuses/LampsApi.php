<?php

declare(strict_types=1);

namespace Tests\Fixtures\GuessedStatuses;

/**
 * The lamps domain's API.
 */
final class LampsApi
{
    /**
     * Whether the lamp is lit.
     */
    public function isLit(string $id): bool
    {
        return $id !== '';
    }

    /**
     * Whether the lamp is dimmed.
     */
    public function isDimmed(string $id): bool
    {
        return $id === '';
    }
}
