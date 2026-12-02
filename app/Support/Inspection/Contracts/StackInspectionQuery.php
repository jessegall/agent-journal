<?php

declare(strict_types=1);

namespace App\Support\Inspection\Contracts;

use App\States\Data\StackTarget;
use App\Support\Inspection\StackInspection;

/**
 * What other Core areas use of the Hooks area's StackInspectionQuery.
 */
interface StackInspectionQuery
{
    /**
     * The stack of the target as the inspector shows it.
     */
    public function forTarget(StackTarget $target): StackInspection;
}
