<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Pipelines\Support;

use App\Deprecated\Bus\Contracts\Pipable;
use Closure;
use App\Deprecated\Bus\Pipelines\Support\Step;
use App\Deprecated\Bus\Pipelines\Support\RepeatedStep;
use App\Deprecated\Bus\Pipelines\Support\ConditionalStep;
use App\Deprecated\Bus\Pipelines\Support\AttemptedStep;
use App\Deprecated\Bus\Pipelines\Support\ResolverStep;

/**
 * A step a pipeline lists inline beside its pipes and pipelines: steps repeated round after round, steps attempted
 * again after a failure, one of two steps run on a condition, or a step a resolver names for each value. It only says what runs; the runner runs it.
 *
 * @deprecated
 */
abstract readonly class Step implements Pipable
{
    /**
     * Runs the steps round after round for as long as the condition holds for the value; the condition is asked
     * before each round, so a value it does not hold for passes through unchanged.
     *
     * @param  class-string<Pipable>|Step|list<class-string<Pipable>|Step>  $steps
     * @param  Closure  $while  takes the value and answers whether another round runs
     */
    public static function repeated(string|Step|array $steps, Closure $while): RepeatedStep
    {
        return new RepeatedStep(is_array($steps) ? $steps : [$steps], $while);
    }

    /**
     * The then steps when the condition holds of the value, else the else steps; with no else steps the value goes on
     * as it came. Each branch is one step or a list run in order.
     *
     * @param  class-string<Pipable>|Step|list<class-string<Pipable>|Step>  $then
     * @param  class-string<Pipable>|Step|list<class-string<Pipable>|Step>  $else
     */
    public static function conditional(
        Closure $condition,
        string|Step|array $then,
        string|Step|array $else = [],
    ): ConditionalStep {
        return new ConditionalStep($condition, is_array($then) ? $then : [$then], is_array($else) ? $else : [$else]);
    }

    /**
     * Runs the steps and the rest of the pipeline after them, again from a fresh value for each attempt, while a
     * failure is one the caller retries.
     *
     * @param  class-string<Pipable>|Step|list<class-string<Pipable>|Step>  $steps
     * @param  Closure  $run  takes the value and the attempt's number, from 1, and answers the value the attempt runs on
     * @param  Closure  $retry  takes the failure and the attempt's value, and answers whether another attempt runs
     */
    public static function attempted(string|Step|array $steps, Closure $run, Closure $retry): AttemptedStep
    {
        return new AttemptedStep(is_array($steps) ? $steps : [$steps], $run, $retry);
    }

    /**
     * Runs the pipe or pipeline a resolver names for the value.
     *
     * @param  Closure  $resolve  takes the value and answers the class of the step that runs on it
     */
    public static function resolvedBy(Closure $resolve): ResolverStep
    {
        return new ResolverStep($resolve);
    }

    /**
     * The step as the runner runs it, given the way the runner turns a list of steps into one run: it takes the
     * carried value and the rest of the pipeline, and returns what the rest returns.
     *
     * @param  Closure(list<class-string<Pipable>|Step>): (Closure(object, Closure(object): object): object)  $sequence
     * @return Closure(object, Closure(object): object): object
     */
    abstract public function run(Closure $sequence): Closure;

    /**
     * The types the step carries on, read without running it, given the types carried to it and the way the validator
     * follows a list of steps; mixed stands for a type only a run can show.
     *
     * @param  list<string>  $carried
     * @param  Closure(list<class-string<Pipable>|Step>, list<string>): list<string>  $follow
     * @return list<string>
     */
    abstract public function carriesOn(array $carried, Closure $follow): array;
}
