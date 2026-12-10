<?php

declare(strict_types=1);

namespace Domain\Scripts\Dtos\Support;

use Domain\Scripts\Data\Flows\FlowEdgeData;
use Domain\Scripts\Data\Flows\FlowNodeData;

/** The nodes and edges of a compiled script before its graph is laid out. 
 * @deprecated
 */
final readonly class FlowGraphDraft
{
    /**
     * @param  array<string, FlowNodeData>  $nodes
     * @param  list<FlowEdgeData>  $edges
     */
    public function __construct(public array $nodes, public array $edges) {}
}
