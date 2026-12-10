<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Pipelines\Support;

use App\Deprecated\Bus\Contracts\Pipable;
use Closure;
use Throwable;
use App\Deprecated\Bus\Pipelines\Support\Step;

/**
 * Steps and the rest of the pipeline after them, run again from the value of each attempt while a failure is one the
 * caller retries; any other failure ends the run as it came.
 *
 * @deprecated
 */
final readonly class AttemptedStep extends Step
{
    /**
     * @param  list<class-string<Pipable>|Step>  $steps
     * @param  Closure(object, int): object  $run  takes the value and the attempt's number, from 1, and answers
     *                                             the value that attempt runs on
     * @param  Closure(Throwable, object): bool  $retry  takes the failure and the attempt's value, and answers
     *                                                   whether another attempt runs; it may throw instead
     */
    public function __construct(private array $steps, private Closure $run, private Closure $retry) {}

    public function run(Closure $sequence): Closure
    {
        $attempt = $sequence($this->steps);
        $run = $this->run;
        $retry = $this->retry;

        return function (object $carried, Closure $next) use ($attempt, $run, $retry): object {
            for ($number = 1; ; $number++) {
                $value = $run($carried, $number);

                try {
                    return $attempt($value, $next);
                } catch (Throwable $failure) {
                    $canRetry = $retry($failure, $value);

                    if (! $canRetry) {
                        throw $failure;
                    }
                }
            }
        };
    }

    public function carriesOn(array $carried, Closure $follow): array
    {
        $unique = array_unique([...$carried, ...$follow($this->steps, $carried)]);

        return array_values($unique);
    }
}
