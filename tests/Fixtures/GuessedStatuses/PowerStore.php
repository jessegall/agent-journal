<?php

declare(strict_types=1);

namespace Tests\Fixtures\GuessedStatuses;

/**
 * The power of each lamp.
 */
final class PowerStore
{
    /**
     * Whether the lamp has power.
     */
    public function isOn(string $id): bool
    {
        return $id !== '';
    }

    /**
     * Whether the lamp saves power.
     */
    public function isSaving(string $id): bool
    {
        return $id === '';
    }
}
