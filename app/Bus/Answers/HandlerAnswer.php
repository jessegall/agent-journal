<?php

declare(strict_types=1);

namespace App\Bus\Answers;

use App\Bus\Enums\AnswerSlot;
use App\Bus\Exceptions\ChildDispatchFailed;
use Generator;

/**
 * A command handler's business result with the work it declares for the end of the attempt: of(value)->then(...).
 *
 * @template TResult
 */
final readonly class HandlerAnswer
{
    /**
     * @param  TResult  $result
     * @param  list<mixed>  $effects
     */
    private function __construct(public mixed $result, public array $effects) {}

    /**
     * @template TValue
     *
     * @param  TValue  $value
     * @return self<TValue>
     */
    public static function of(mixed $value = null): self
    {
        return new self($value, []);
    }

    /**
     * The same result with these parts added to the work that runs when the attempt finishes.
     *
     * @return self<TResult>
     */
    public function then(mixed ...$effects): self
    {
        return new self($this->result, [...$this->effects, ...array_values($effects)]);
    }

    /**
     * Gives each yielded part and the terminal to the frame; a yielded child that failed is thrown back into the
     * producer at its yield. Only the frame's acceptance is caught, never the producer's own code.
     */
    public static function drive(AnswerFrame $frame, mixed $returned): mixed
    {
        if ($returned instanceof Generator) {
            while ($returned->valid()) {
                try {
                    $reply = $frame->accept($returned->current(), AnswerSlot::Yielded);
                } catch (ChildDispatchFailed $failure) {
                    $returned->throw($failure->cause);

                    continue;
                }

                $returned->send($reply);
            }

            return $frame->finish($frame->accept($returned->getReturn(), AnswerSlot::Returned));
        }

        return $frame->finish($frame->accept($returned, AnswerSlot::Returned));
    }
}
