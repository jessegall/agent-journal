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
     * @param Closure(HistoryPosition, mixed): YieldResult $advance
     */
    public function drive(HistoryPosition $start, Closure $run, Data $input, Closure $advance): StreamResult
    {
        $position = $start;

        try {
            $steps = $this->start($run, $input);
            $hasStep = $steps->valid();
        } catch (Throwable) {
            return new StreamResult($position, RoutineOutcome::failed('routine_failed'));
        }

        while ($hasStep) {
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

            $hasStep = $steps->valid();
        }

        $outcome = RoutineOutcome::returned($steps->getReturn());

        return new StreamResult($position, $outcome);
    }

    /**
     * @return Generator<int, mixed, mixed, mixed>
     */
    private function start(Closure $run, Data $input): Generator
    {
        $steps = $run($input);

        if (! $steps instanceof Generator) {
            throw RoutineSignatureInvalid::forMethod($input::class, 'run');
        }

        return $steps;
    }
}
