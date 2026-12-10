<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Validators\PipelineRulesValidator;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * A pipeline is the definition of a run of steps, or the adapter that runs one; a pipe is one step and never runs a
 * pipeline, not even through a service it is given, save the state builder. Nesting, repetition and
 * choice are steps of a definition: a nested pipeline, or a Step listed inline.
 */
#[TimeLimit(seconds: 15, reason: 'It reads every class of Core, the domains and the module fixtures.')]
final class PipelineRulesTest extends TestCase
{
    public function test_every_class_named_a_pipeline_is_a_definition_and_no_pipe(): void
    {
        $this->assertNoResults(self::classesBreaking(PipelineRulesValidator::WRONGLY_NAMED));
    }

    /**
     * A pipeline's name says what it does: a verb and its object, such as ReadListPipeline.
     */
    public function test_every_pipeline_is_named_by_what_it_does(): void
    {
        $this->assertNoResults(self::classesBreaking(PipelineRulesValidator::VAGUE_NAME));
    }

    public function test_no_pipe_runs_a_pipeline(): void
    {
        $this->assertNoResults(self::classesBreaking(PipelineRulesValidator::RUNS_PIPELINE));
    }

    /**
     * The runner builds a pipe once and keeps it, so under a long-lived server a pipe outlives the request it was built
     * in. A container it was given then is that first request's, or the worker's, and what it makes from it belongs to
     * no request in hand: a pipe asks the container of the moment instead (Container::getInstance()).
     */
    public function test_no_pipe_keeps_a_container(): void
    {
        $this->assertNoResults(self::classesBreaking(PipelineRulesValidator::KEEPS_CONTAINER));
    }

    /**
     * The classes the project holds that break the rule.
     *
     * @return list<string>
     */
    private static function classesBreaking(string $rule): array
    {
        $faults = ArchitectureTester::findingsOf(PipelineRulesValidator::class);
        $broken = array_filter($faults, fn (string $fault) => str_starts_with($fault, "{$rule}\t"));

        return array_values(array_map(fn (string $fault) => substr($fault, strlen($rule) + 1), $broken));
    }
}
