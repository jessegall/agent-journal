<?php

declare(strict_types=1);

namespace App\Access\Contracts;

interface OperationNameCatalogue
{
    /**
     * Whether an operation of that name is known.
     */
    public function has(string $operation): bool;
}
