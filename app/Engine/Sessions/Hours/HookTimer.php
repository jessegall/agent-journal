<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Hours;

use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Models\DriverRun;
use Illuminate\Container\Attributes\Scoped;

/**
 * Notes when each part of the hook call of a request began and ended. Until the answer went out it only reads the clock,
 * so it holds nobody up and nothing in it can go wrong.
 */
#[Scoped]
final class HookTimer
{
    /**
     * The sort of tool of a hook that is about no tool.
     */
    private const string NO_TOOL = 'none';

    private float $walkStartedAt = 0.0;

    private float $walkEndedAt = 0.0;

    private float $lineStartedAt = 0.0;

    private float $lineEndedAt = 0.0;

    /**
     * The run, the call and the response of the walk that ended; empty until then.
     *
     * @var array{}|array{DriverRun, HookCall, HookResponse}
     */
    private array $walked = [];

    /**
     * Notes that the states are about to get a call.
     */
    public function startWalk(): void
    {
        $this->walked = [];
        $this->lineEndedAt = 0.0;
        $this->walkStartedAt = microtime(true);
    }

    /**
     * Notes that the states decided on the call of the run.
     */
    public function endWalk(DriverRun $run, HookCall $call, HookResponse $response): void
    {
        $this->walkEndedAt = microtime(true);
        $this->walked = [$run, $call, $response];
    }

    /**
     * Notes that a shell line is about to be read.
     */
    public function startLine(): void
    {
        $this->lineStartedAt = microtime(true);
    }

    /**
     * Notes that the shell line was judged, and rewritten when it may run.
     */
    public function endLine(): void
    {
        $this->lineEndedAt = microtime(true);
    }

    /**
     * How long each part of the hook took, once all of it is done; none when no states got one.
     *
     * @param  float  $cameAt  when the request came in, in seconds of the clock
     * @param  float  $repliedAt  when its answer was ready
     * @param  Option<int>  $doorMs  how long it stood at the front door before that
     * @return Option<HookTiming>
     */
    public function timingOf(float $cameAt, float $repliedAt, Option $doorMs = new None()): Option
    {
        if ($this->walked === []) {
            return new None();
        }

        [$run, $call, $response] = $this->walked;

        $toolType = $call->toolName->map(static fn (): string => $call->toolType->value)->getOrElse(self::NO_TOOL);

        $walkedMs = HookTiming::millisecondsBetween($this->walkStartedAt, $this->walkEndedAt);
        $recordedMs = HookTiming::millisecondsBetween($this->walkEndedAt, $repliedAt);
        $afterMs = HookTiming::millisecondsBetween($repliedAt, microtime(true));

        $timing = new HookTiming(
            actorId: $run->actor_id,
            driver: $run->driver::key(),
            hookType: $call->event,
            toolType: $toolType,
            isRefused: $response->decision->isRefusal(),
            isSpoken: $response->context->isDefined(),
            cameAt: $cameAt,
            repliedAt: $repliedAt,
            walkedMs: $walkedMs,
            recordedMs: $recordedMs,
            afterMs: $afterMs,
            lineMs: $this->lineMs(),
            doorMs: $doorMs,
        );

        return new Some($timing);
    }

    /**
     * How long the shell line took; none for a hook without one.
     *
     * @return Option<int>
     */
    private function lineMs(): Option
    {
        if ($this->lineEndedAt === 0.0) {
            return new None();
        }

        return new Some(HookTiming::millisecondsBetween($this->lineStartedAt, $this->lineEndedAt));
    }
}
