<?php

declare(strict_types=1);

namespace App\Deprecated\Access\Contracts;

/**
 * @deprecated
 */
interface CleanupAdmission
{
    /**
     * Refuses unless the current actor holds the maintenance capability.
     */
    public function assertCleanupGranted(string $capability): void;
}
