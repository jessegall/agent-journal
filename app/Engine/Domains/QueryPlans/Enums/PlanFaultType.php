<?php

declare(strict_types=1);

namespace App\Engine\Domains\QueryPlans\Enums;

/**
 * How a node of a query plan reads a table without an index its condition can use.
 */
enum PlanFaultType: string
{
    /**
     * The table is read row by row.
     */
    case Sequential = 'sequential';

    /**
     * An index gives the rows in its order, with no condition on its columns.
     */
    case WithoutCondition = 'without_condition';

    /**
     * An index is used beyond its first column, which is the one a condition would need to skip to.
     */
    case SkipsFirstColumn = 'skips_first_column';
}
