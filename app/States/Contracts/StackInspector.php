<?php

declare(strict_types=1);

namespace App\States\Contracts;

use App\States\Data\StackTarget;
use App\States\Inspection\Data\StackInspection;

/**
 * What other Core areas use of the Hooks area's StackInspectionQuery.
 *
 * @deprecated
 */
interface StackInspector
{
    /**
     * The stack of the target as the inspector shows it.
     */
    public function forTarget(StackTarget $target): StackInspection;
}
