<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use App\Bus\Routines\Exceptions\RoutineSignatureInvalid;
use Closure;
use Generator;
use Spatie\LaravelData\Data;
use Throwable;

final readonly class RoutineStream
{
    /**
     * @param  Closure(HistoryPosition, mixed): YieldResult  $advance
     */
    public function drive(HistoryPosition $start, Closure $run, Data $input, Closure $advance): StreamResult
    {
        try {
            $steps = $this->start($run, $input);

            if (! $steps->valid()) {
                return $this->finished($start, $steps);
            }
        } catch (Throwable) {
            return new StreamResult($start, RoutineOutcome::failed('routine_failed'));
        }

        return $this->walk($start, $steps, $advance);
    }

    /**
     * @param  Generator<int, mixed, mixed, mixed>  $steps
     * @param  Closure(HistoryPosition, mixed): YieldResult  $advance
     */
    private function walk(HistoryPosition $start, Generator $steps, Closure $advance): StreamResult
    {
        $position = $start;

        do {
            $result = $advance($position, $steps->current());

            if ($result->outcome->isPending()) {
                return new StreamResult($position, $result->outcome);
            }

            $position = $position->next();

            try {
                $result->outcome->sendTo($steps, $result->entryId);
            } catch (Throwable) {
                return new StreamResult($position, RoutineOutcome::failed('routine_failed'));
            }

        } while ($steps->valid());

        return $this->finished($position, $steps);
    }

    /**
     * @param  Generator<int, mixed, mixed, mixed>  $steps
     */
    private function finished(HistoryPosition $position, Generator $steps): StreamResult
    {
        $outcome = RoutineOutcome::returned($steps->getReturn());

        return new StreamResult($position, $outcome);
    }

    /**
     * @return Generator<int, mixed, mixed, mixed>
     */
    private function start(Closure $run, Data $input): Generator
    {
        $steps = $run($input);

        if (! $this->isGenerator($steps)) {
            throw RoutineSignatureInvalid::forMethod($input::class, 'run');
        }

        return $steps;
    }

    /**
     * @phpstan-assert-if-true Generator $steps
     *
     * @phpstan-assert-if-false !\Generator $steps
     */
    private function isGenerator(mixed $steps): bool
    {
        return $steps instanceof Generator;
    }
}
