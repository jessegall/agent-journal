<?php

declare(strict_types=1);

namespace App\Deprecated\Processes;

use App\Deprecated\Processes\Data\ExecutionPlan;
use App\Deprecated\Processes\Dtos\ShellTree;
use App\Deprecated\Processes\Exceptions\ExecutionPlanRefused;
use App\Deprecated\Shell\Dtos\Classification;
use App\Deprecated\Shell\Enums\ParseOutcome;
use App\Deprecated\Support\Syntax\TreeParser;
use App\Deprecated\Processes\PlanBuilder;
use App\Deprecated\Processes\SegmentNumberAllocator;

/**
 * Lowers a completely read and fully known command line into its execution plan.
 *
 * @deprecated
 */
final readonly class ExecutionPlanner
{
    public function __construct(private TreeParser $syntax) {}

    /**
     * @throws ExecutionPlanRefused
     */
    public function plan(ShellTree $tree, Classification $classification): ExecutionPlan
    {
        if ($tree->outcome !== ParseOutcome::Complete) {
            throw ExecutionPlanRefused::incomplete();
        }

        if (! $classification->isRunnable()) {
            throw ExecutionPlanRefused::unknown();
        }

        $root = new PlanBuilder(
            $tree,
            $this->syntax,
            [],
            new SegmentNumberAllocator(count($tree->nodes)),
            $classification->verifiedOperations(),
        )->root();

        $treeDigest = hash('sha256', $tree->dialect->value."\x00".$tree->source);

        return new ExecutionPlan(
            $root,
            $treeDigest,
        );
    }
}
