<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RenameColumns;

/**
 * Reads a parcel's column, and a lamp's property of the same name.
 */
final class Depot
{
    /**
     * Whether the parcel left while the lamp was on.
     */
    public function hasSent(Parcel $parcel, Lamp $lamp): bool
    {
        return $parcel->status === 'sent' && $lamp->state === 'on';
    }
}
