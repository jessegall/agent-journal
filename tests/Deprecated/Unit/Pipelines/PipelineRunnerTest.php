<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Pipelines;

use App\Deprecated\Bus\Pipelines\Exceptions\StepOutOfOrder;
use App\Deprecated\Bus\Pipelines\Support\BuiltStepCache;
use App\Deprecated\Bus\Pipelines\Support\PipelineRunner;
use App\Deprecated\Bus\Pipelines\Support\Step;
use App\Engine\Reflection\CachedReflectorFactory;
use Closure;
use Illuminate\Container\Container;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Fixtures\Pipelines\AddOneToCount;
use Tests\Fixtures\Pipelines\Counted;
use Tests\Fixtures\Pipelines\CountIntoWordsPipeline;
use Tests\Fixtures\Pipelines\CountLastWordPipeline;
use Tests\Fixtures\Pipelines\CountTextPipeline;
use Tests\Fixtures\Pipelines\CountWord;
use Tests\Fixtures\Pipelines\CountWordsPipeline;
use Tests\Fixtures\Pipelines\DropFirstWord;
use Tests\Fixtures\Pipelines\RefuseEarlyAttempt;
use Tests\Fixtures\Pipelines\WordText;
use Throwable;

/**
 * A pipeline hands each step's stage to the next, nests pipelines, repeats rounds and chooses steps, is resolved once
 * per request, runs steps listed inline, and names a step that stands out of order.
 */
final class PipelineRunnerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Container::setInstance(new Container());
    }

    protected function tearDown(): void
    {
        Container::setInstance(null);

        parent::tearDown();
    }

    public function test_each_pipe_turns_its_stage_into_the_next_and_the_pipeline_is_resolved_once(): void
    {
        CountWord::$built = 0;
        $pipelines = new PipelineRunner(new CachedReflectorFactory(), []);

        $first = $pipelines->run(CountWordsPipeline::class, new WordText('three small words'), Counted::class);
        $second = $pipelines->run(CountWordsPipeline::class, new WordText('two words'), Counted::class);

        $this->assertSame([3, 2], [$first->count, $second->count]);
        $this->assertSame(1, CountWord::$built);
    }

    public function test_a_new_request_builds_its_pipes_anew_so_no_pipe_carries_one_request_into_the_next(): void
    {
        CountWord::$built = 0;
        $container = Container::getInstance();
        $pipelines = new PipelineRunner(new CachedReflectorFactory(), []);

        $pipelines->run(CountWordsPipeline::class, new WordText('one'), Counted::class);
        $pipelines->run(CountWordsPipeline::class, new WordText('two'), Counted::class);
        $container->forgetScopedInstances();
        $pipelines->run(CountWordsPipeline::class, new WordText('three'), Counted::class);

        $this->assertSame(2, CountWord::$built);
    }

    public function test_a_runner_made_before_a_request_builds_in_the_container_of_that_request(): void
    {
        $madeIn = Container::getInstance();
        $pipelines = new PipelineRunner(new CachedReflectorFactory(), []);
        $request = new Container();
        Container::setInstance($request);

        $counted = $pipelines->run(CountWordsPipeline::class, new WordText('a b'), Counted::class);

        $this->assertSame(2, $counted->count);
        $this->assertTrue($request->resolved(BuiltStepCache::class));
        $this->assertFalse($madeIn->resolved(BuiltStepCache::class));
    }

    public function test_steps_listed_inline_run_in_order_with_no_definition_class(): void
    {
        $pipelines = new PipelineRunner(new CachedReflectorFactory(), []);

        $counted = $pipelines->runSteps([CountWord::class], new WordText('three small words'), Counted::class);

        $this->assertSame(3, $counted->count);
        $this->expectException(StepOutOfOrder::class);
        $pipelines->runSteps([CountWord::class], new WordText('a b'), WordText::class);
    }

    public function test_a_conditional_step_with_no_else_lets_the_value_go_on_when_its_condition_fails(): void
    {
        $text = 'two words';
        $pipelines = new PipelineRunner(new CachedReflectorFactory(), []);
        $dropWhenLong = [
            Step::conditional(fn (WordText $words) => str_word_count($words->text) > 2, then: DropFirstWord::class),
        ];

        $short = $pipelines->runSteps($dropWhenLong, new WordText($text), WordText::class);
        $kept = 'small words';
        $long = $pipelines->runSteps($dropWhenLong, new WordText("three {$kept}"), WordText::class);

        $this->assertSame([$text, $kept], [$short->text, $long->text]);
    }

    public function test_an_attempted_step_runs_again_from_each_attempts_value_while_its_failure_is_retried(): void
    {
        $pipelines = new PipelineRunner(new CachedReflectorFactory(), []);
        $attempted = fn (Closure $retry) => [
            Step::attempted(
                RefuseEarlyAttempt::class,
                run: fn (WordText $words, int $attempt) => new WordText(str_repeat('word ', $attempt)),
                retry: $retry,
            ),
            CountWord::class,
        ];

        $counted = $pipelines->runSteps(
            $attempted(fn (Throwable $failure) => $failure instanceof RuntimeException),
            new WordText('start'),
            Counted::class,
        );

        $this->assertSame(3, $counted->count);
        $this->expectException(RuntimeException::class);
        $pipelines->runSteps($attempted(fn () => false), new WordText('start'), Counted::class);
    }

    public function test_a_pipe_handed_a_stage_it_does_not_take_is_named(): void
    {
        Container::getInstance()->bind(CountWordsPipeline::class, fn () => new CountWordsPipeline(times: 2));

        $this->expectException(StepOutOfOrder::class);
        $this->expectExceptionMessage(StepOutOfOrder::handing(CountWord::class, new Counted(0))->getMessage());

        new PipelineRunner(new CachedReflectorFactory(), [])->run(CountWordsPipeline::class, new WordText('a b'), Counted::class);
    }

    public function test_a_run_that_ends_on_another_stage_is_named(): void
    {
        $this->expectException(StepOutOfOrder::class);
        $this->expectExceptionMessage(
            StepOutOfOrder::ending(CountWordsPipeline::class, WordText::class, new Counted(0))->getMessage(),
        );

        new PipelineRunner(new CachedReflectorFactory(), [])->run(CountWordsPipeline::class, new WordText('a b'), WordText::class);
    }

    public function test_a_value_the_pipeline_does_not_take_is_refused_before_its_first_step(): void
    {
        $this->expectException(StepOutOfOrder::class);
        $this->expectExceptionMessage(
            StepOutOfOrder::entering(CountWordsPipeline::class, WordText::class, new Counted(0))->getMessage(),
        );

        new PipelineRunner(new CachedReflectorFactory(), [])->run(CountWordsPipeline::class, new Counted(0), Counted::class);
    }

    public function test_a_pipeline_that_ends_on_another_type_than_it_declares_is_refused(): void
    {
        $this->expectException(StepOutOfOrder::class);
        $this->expectExceptionMessage(
            StepOutOfOrder::leaving(CountIntoWordsPipeline::class, WordText::class, new Counted(2))->getMessage(),
        );

        new PipelineRunner(new CachedReflectorFactory(), [])->run(CountIntoWordsPipeline::class, new WordText('a b'), WordText::class);
    }

    public function test_a_nested_pipeline_a_repeated_pipeline_and_a_choice_run_as_steps(): void
    {
        $pipelines = new PipelineRunner(new CachedReflectorFactory(), []);

        $counted = $pipelines->run(CountLastWordPipeline::class, new WordText('one two three'), Counted::class);
        $nothing = $pipelines->run(CountLastWordPipeline::class, new WordText(''), Counted::class);

        $this->assertSame([1, -1], [$counted->count, $nothing->count]);
    }

    public function test_a_pipe_with_next_replies_without_the_rest_and_a_context_pipe_carries_its_value_on(): void
    {
        $pipelines = new PipelineRunner(new CachedReflectorFactory(), []);

        $empty = $pipelines->run(CountTextPipeline::class, new WordText(''), Counted::class);
        $words = $pipelines->run(CountTextPipeline::class, new WordText('two words'), Counted::class);

        $this->assertSame([0, 2], [$empty->count, $words->count]);
    }

    public function test_middleware_config_names_for_a_pipeline_runs_around_its_steps(): void
    {
        $pipelines = new PipelineRunner(new CachedReflectorFactory(), [CountTextPipeline::class => [AddOneToCount::class]]);

        $counted = $pipelines->run(CountTextPipeline::class, new WordText('two words'), Counted::class);

        $this->assertSame(3, $counted->count);
    }
}
