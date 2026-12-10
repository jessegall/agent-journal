<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Hooks\StateEvents;

use App\Deprecated\Drivers\Hooks\Exceptions\StateEventReentry;
use App\Deprecated\Projects\CurrentProject;
use App\Deprecated\States\Data\StackTarget;
use Closure;
use Illuminate\Container\Attributes\Scoped;

/**
 * Tracks stack evaluation and active frame/event deliveries in this request.
 *
 * @deprecated
 */
#[Scoped]
final class StateEventActivity
{
    private const int MAXIMUM_DEPTH = 10;

    /**
     * @var array<string, true>
     */
    private array $evaluating = [];

    /**
     * @var list<array<string, true>>
     */
    private array $deliveries = [];

    public function __construct(private readonly CurrentProject $projects) {}

    /**
     * Runs a state's listener for its target under the target agent's project, whoever raised the fact.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function evaluate(StackTarget $target, Closure $work): mixed
    {
        $before = $this->evaluating;
        $this->evaluating[$target->description()] = true;

        try {
            return $this->projects->forTarget($target, $work);
        } finally {
            $this->evaluating = $before;
        }
    }

    /**
     * Readies the evaluation of a fact's whole audience: every target agent's project is read at once, not per stack.
     *
     * @param  list<StackTarget>  $targets
     */
    public function prepareFor(array $targets): void
    {
        $this->projects->knowProjectsOf($targets);
    }

    public function assertNotReentered(StackTarget $target): void
    {
        if ($this->isEvaluatingTarget($target)) {
            throw StateEventReentry::duringEvaluation($target);
        }
    }

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function delivering(Closure $work): mixed
    {
        if ($this->hasReachedDeliveryDepth()) {
            throw StateEventReentry::depth(self::MAXIMUM_DEPTH);
        }

        $this->deliveries[] = [];

        try {
            return $work();
        } finally {
            array_pop($this->deliveries);
        }
    }

    public function trackOrigin(StackTarget $target, string $frame, string $event): void
    {
        $delivery = array_key_last($this->deliveries);

        if ($delivery === null) {
            throw StateEventReentry::outsideDelivery();
        }

        $key = $target->description()."/{$frame}/{$event}";

        if ($this->hasActiveOrigin($key)) {
            throw StateEventReentry::cycle($target, $frame, $event);
        }

        $this->deliveries[$delivery][$key] = true;
    }

    private function isEvaluatingTarget(StackTarget $target): bool
    {
        return isset($this->evaluating[$target->description()]);
    }

    private function hasReachedDeliveryDepth(): bool
    {
        return count($this->deliveries) >= self::MAXIMUM_DEPTH;
    }

    private function hasActiveOrigin(string $key): bool
    {
        return array_any($this->deliveries, static fn (array $active): bool => isset($active[$key]));
    }
}
