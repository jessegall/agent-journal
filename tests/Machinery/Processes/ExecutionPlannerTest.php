<?php

declare(strict_types=1);

namespace Tests\Machinery\Processes;

use App\Exceptions\ExecutionPlanRefused;
use App\Processes\ExecutionPlanner;
use App\Processes\Values\PlanStep;
use App\Values\ExecutionPlan;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\Processes\ClassifiesLines;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The planner lowers the tree admission judged: each child shell's parts take numbers of their own, and a form the
 * runner cannot run as written is refused before anything starts.
 */
#[TestsMachinery(ExecutionPlanner::class)]
final class ExecutionPlannerTest extends TestCase
{
    use ClassifiesLines;
    use RefreshHookDatabase;

    /** A here-document body with a dollar sign that a quoted delimiter keeps as written. */
    private const string HERE_BODY = "price \$5\n";

    public function test_two_child_shells_never_share_a_part_number(): void
    {
        $nodes = $this->nodesOf($this->plan("sh -c 'pwd' && sh -c 'pwd'")->root);

        $this->assertSame(array_values(array_unique($nodes)), $nodes);
    }

    public function test_a_quoted_here_document_runs_its_body_as_written(): void
    {
        $plan = $this->plan("cat <<'END'\n".self::HERE_BODY.'END');

        $this->assertSame(self::HERE_BODY, $plan->root->redirects[0]->target->pieces[0]);
    }

    public function test_what_the_runner_would_run_otherwise_than_written_is_refused_before_start(): void
    {
        foreach ([
            "cat <<END\nprice \$5\nEND",
            '{ pwd; pwd; } > out.txt',
            'cat <(pwd)',
        ] as $line) {
            $this->assertThrows(fn () => $this->plan($line), ExecutionPlanRefused::class);
        }
    }

    private function plan(string $line): ExecutionPlan
    {
        $classification = $this->classify($line);

        return $this->app->make(ExecutionPlanner::class)->plan($classification->tree, $classification);
    }

    /**
     * @return list<int>
     */
    private function nodesOf(PlanStep $step): array
    {
        return [$step->node, ...array_merge(...array_map($this->nodesOf(...), $step->children))];
    }
}
