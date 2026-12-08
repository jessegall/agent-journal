<?php

declare(strict_types=1);

namespace App\Projects\Data\Contracts;

use App\Bus\Routines\Contracts\RoutineData;

/**
 * What the project manager prints when a command it ran ends, named by the operation it answers.
 */
interface ProjectReceipt extends RoutineData
{
    public string $operationId { get; }
}
