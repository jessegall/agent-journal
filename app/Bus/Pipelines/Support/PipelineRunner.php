<?php

declare(strict_types=1);

namespace App\Bus\Pipelines\Support;

use App\Bus\Contracts\Pipable;
use App\Bus\Contracts\Pipe;
use App\Bus\Contracts\PipelineDefinition;
use App\Bus\Contracts\PipelineRunner as PipelineRunnerContract;
use App\Bus\Effects\CurrentEffectStack;
use App\Bus\Pipelines\Exceptions\StepOutOfOrder;
use App\Support\Reflection\Contracts\ReflectorFactory;
use Closure;
use Illuminate\Container\Attributes\Config;
use Illuminate\Container\Attributes\Singleton;
use Illuminate\Container\Container;
use PhpOption\Option;
use Throwable;

/**
 * Runs a pipeline: each step is handed the carried value and the rest, configured middleware first.
 * It builds every pipe once per request from the container in hand; a value out of order throws StepOutOfOrder.
 */
#[Singleton]
final class PipelineRunner implements PipelineRunnerContract
{
    /**
     * @param  array<class-string<PipelineDefinition<object, object>>, list<class-string<Pipe>>>  $middleware
     */
    public function __construct(
        private readonly ReflectorFactory $reflectors,
        #[Config('journal.pipelines.middleware')]
        private readonly array $middleware,
    ) {}

    /**
     * Runs the input through every step of the definition and returns the output of the last step.
     *
     * @template TOutput of object
     *
     * @param  class-string<PipelineDefinition<object, object>>  $definition
     * @param  class-string<TOutput>  $output
     * @return TOutput
     */
    public function run(string $definition, object $input, string $output): object
    {
        return $this->runForEffectOwner(fn () => $this->runDefinition($definition, $input, $output));
    }

    /**
     * @template TOutput of object
     *
     * @param  class-string<PipelineDefinition<object, object>>  $definition
     * @param  class-string<TOutput>  $output
     * @return TOutput
     */
    private function runDefinition(string $definition, object $input, string $output): object
    {
        $pipelineOutput = $this->step($definition)($input, self::end(...));

        if (! $this->reflectors->make($output)->isInstance($pipelineOutput)) {
            throw StepOutOfOrder::ending($definition, $output, $pipelineOutput);
        }

        return $pipelineOutput;
    }

    /**
     * Runs the input through the steps listed here, in order, with no definition class.
     *
     * @template TOutput of object
     *
     * @param  list<class-string<Pipable>|Step>  $steps
     * @param  class-string<TOutput>  $output
     * @return TOutput
     */
    public function runSteps(array $steps, object $input, string $output): object
    {
        return $this->runForEffectOwner(fn () => $this->runSequence($steps, $input, $output));
    }

    /**
     * @template TOutput of object
     *
     * @param  list<class-string<Pipable>|Step>  $steps
     * @param  class-string<TOutput>  $output
     * @return TOutput
     */
    private function runSequence(array $steps, object $input, string $output): object
    {
        $pipelineOutput = $this->sequence($steps)($input, self::end(...));

        if (! $this->reflectors->make($output)->isInstance($pipelineOutput)) {
            throw StepOutOfOrder::endingSteps($output, $pipelineOutput);
        }

        return $pipelineOutput;
    }

    /**
     * @template TOutput of object
     *
     * @param  Closure(): TOutput  $run
     * @return TOutput
     */
    private function runForEffectOwner(Closure $run): object
    {
        $container = Container::getInstance();
        $owner = $container->make(CurrentEffectStack::class)->owner();

        try {
            $owner?->assertHealthy();
            $result = $run();
            $owner?->assertHealthy();

            return $result;
        } catch (Throwable $failure) {
            $owner?->poison($failure);

            throw $failure;
        }
    }

    /**
     * The pipe or pipeline a class names, built the first time it runs in the request in hand.
     *
     * @param  class-string<Pipable>  $class
     * @return Closure(object, Closure(object): object): object
     */
    private function step(string $class): Closure
    {
        $container = Container::getInstance();

        return $container->make(BuiltStepCache::class)->remember($class, fn () => $this->build($container->make($class)));
    }

    /**
     * A pipeline runs whole as one step, its middleware first, and what it hands out is carried on.
     *
     * @return Closure(object, Closure(object): object): object
     */
    private function build(object $made): Closure
    {
        if (! $this->isPipelineDefinition($made)) {
            return ResolvedPipe::of($made)->handle(...);
        }

        $steps = $this->sequence([
            ...Option::fromArraysValue($this->middleware, $made::class)->getOrElse([]),
            ...$made->pipes(),
        ]);

        $whole = $this->checked($made, fn (object $input): object => $steps($input, self::end(...)));

        return fn (object $carried, Closure $next): object => $next($whole($carried));
    }

    /**
     * The definition's run between its two checks: the value handed in must be its declared input before the first
     * step, and the value coming out its declared output after the last.
     *
     * @param  PipelineDefinition<object, object>  $definition
     * @param  Closure(object): object  $run
     * @return Closure(object): object
     */
    private function checked(PipelineDefinition $definition, Closure $run): Closure
    {
        $input = $this->reflectors->make($definition->input);
        $output = $this->reflectors->make($definition->output);

        return function (object $value) use ($definition, $input, $output, $run): object {
            if (! $input->isInstance($value)) {
                throw StepOutOfOrder::entering($definition::class, $definition->input, $value);
            }

            $handedOut = $run($value);

            if (! $output->isInstance($handedOut)) {
                throw StepOutOfOrder::leaving($definition::class, $definition->output, $handedOut);
            }

            return $handedOut;
        };
    }

    /**
     * One run through the steps in order, chained from the last back so each step's next is the rest. A pipe or
     * pipeline is looked up only when the run reaches it, so a pipeline may list a pipeline that lists it again.
     *
     * @param  list<class-string<Pipable>|Step>  $steps
     * @return Closure(object, Closure(object): object): object
     */
    private function sequence(array $steps): Closure
    {
        $runs = array_map($this->runOf(...), $steps);

        return fn (object $carried, Closure $next): object => $this->chained($runs, $next)($carried);
    }

    /**
     * The runs chained from the last back, so each one's next is the rest and the last one's is the given next.
     *
     * @param  list<Closure(object, Closure(object): object): object>  $runs
     * @param  Closure(object): object  $next
     * @return Closure(object): object
     */
    private function chained(array $runs, Closure $next): Closure
    {
        $runsLastFirst = array_reverse($runs);

        return array_reduce($runsLastFirst, self::linked(...), $next);
    }

    /**
     * @param  Closure(object): object  $rest
     * @param  Closure(object, Closure(object): object): object  $run
     * @return Closure(object): object
     */
    private static function linked(Closure $rest, Closure $run): Closure
    {
        return fn (object $value): object => $run($value, $rest);
    }

    /**
     * A class is looked up the first time the run reaches it and kept for the rest of the run, so a step repeated
     * for every token is built once.
     *
     * @param  class-string<Pipable>|Step  $step
     * @return Closure(object, Closure(object): object): object
     */
    private function runOf(string|Step $step): Closure
    {
        if (! $this->isStepText($step)) {
            return $step->run($this->sequence(...));
        }

        $built = null;

        return function (object $carried, Closure $next) use ($step, &$built): object {
            $built ??= $this->step($step);

            return $built($carried, $next);
        };
    }

    /**
     * The end of a run: the value the last step carried is the run's output.
     */
    private static function end(object $carried): object
    {
        return $carried;
    }

    /** @phpstan-assert-if-true PipelineDefinition<object, object> $made */
    private function isPipelineDefinition(object $made): bool
    {
        return $made instanceof PipelineDefinition;
    }

    /** @phpstan-assert-if-true string $step */
    private function isStepText(string|Step $step): bool
    {
        return is_string($step);
    }
}
