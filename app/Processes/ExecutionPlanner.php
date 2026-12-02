<?php

declare(strict_types=1);

namespace App\Processes;

use App\CommandRules\Data\Classification;
use App\CommandRules\Enums\ParseOutcome;
use App\Processes\Data\ExecutionPlan;
use App\Processes\Data\ShellTree;
use App\Processes\Exceptions\ExecutionPlanRefused;
use App\Support\Syntax\TreeParser;

/**
 * Lowers a completely read and fully known command line into its execution plan.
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

        if (! $classification->isKnown()) {
            throw ExecutionPlanRefused::unknown();
        }

        return new ExecutionPlan(
            new PlanBuilder(
                $tree,
                $this->syntax,
                [],
                new PartNumbers(count($tree->nodes)),
                $classification->verifiedOperations(),
            )->root(),
            hash('sha256', $tree->dialect->value."\0".$tree->source),
        );
    }
}
