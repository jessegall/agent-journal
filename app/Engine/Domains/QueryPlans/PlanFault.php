<?php

declare(strict_types=1);

namespace App\Engine\Domains\QueryPlans;

use App\Engine\Domains\QueryPlans\Enums\PlanFaultType;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * One node of a query plan that reads a table without an index its condition can use, with what it reads.
 */
final readonly class PlanFault
{
    /**
     * @param  string  $table  the table the node reads
     * @param  PlanFaultType  $type  how it reads it
     * @param  Option<string>  $detail  the filter or the condition the node has
     * @param  Option<string>  $index  the index the node uses, when it uses one
     */
    public function __construct(
        public string $table,
        public PlanFaultType $type,
        public Option $detail = new None(),
        public Option $index = new None(),
    ) {}
}
