<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Processes;

use App\Deprecated\Processes\Data\ExecutionPlan;
use App\Deprecated\Processes\Data\PlanStep;
use App\Deprecated\Processes\Exceptions\ExecutionPlanRefused;
use App\Deprecated\Processes\ExecutionPlanner;
use App\Deprecated\Shell\Enums\StepType;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\Processes\ClassifiesLines;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * The planner lowers the tree admission judged: each child shell's segments take numbers of their own, and a form the
 * runner cannot run as written is refused before anything starts.
 */
#[TestsMachinery(ExecutionPlanner::class)]
final class ExecutionPlannerTest extends TestCase
{
    use ClassifiesLines;
    use RefreshHookDatabase;

    /** A here-document body with a dollar sign that a quoted delimiter keeps as written. */
    private const string HERE_BODY = "price \$5\n";

    public function test_two_child_shells_never_share_a_segment_number(): void
    {
        $nodes = $this->nodesOf($this->plan("sh -c 'pwd' && sh -c 'pwd'")->root);

        $this->assertSame(array_values(array_unique($nodes)), $nodes);
    }

    /**
     * A build's segment runs as its rule's operation, the name its reader and approvals use; any other command as its
     * program.
     */
    public function test_a_build_runs_as_its_rules_operation_and_a_plain_command_as_its_program(): void
    {
        $build = $this->plan('go build -a -trimpath -o /tmp/hello main.go')->root;
        $plain = $this->plan('pwd')->root;

        $this->assertSame([['go', 'build'], ['pwd']], [explode(' ', $build->operation), explode(' ', $plain->operation)]);
    }

    /**
     * A printf that writes to a file runs as the printf program, so its file is written where its commands run;
     * without a redirect it stays the shell's own.
     */
    public function test_a_printf_into_a_file_runs_as_its_program(): void
    {
        $this->assertSame(
            [StepType::Command, StepType::Builtin],
            [$this->plan("printf 'x' > out.txt")->root->type, $this->plan("printf 'x'")->root->type],
        );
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
