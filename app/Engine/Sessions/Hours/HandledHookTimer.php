<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Hours;

use App\Engine\Options\Some;
use App\Engine\Sessions\Dto\HookWait;
use App\Engine\Sessions\Dto\ObservedHookCall;
use Illuminate\Container\Attributes\Scoped;

/**
 * Holds how long agents waited for the hooks that are handled now, until those are saved. Each worker adds to the same row
 * of an hour, so within the transaction of the hooks one would hold up the others.
 */
#[Scoped]
final class HandledHookTimer
{
    /**
     * @var list<HookTiming>
     */
    private array $timings = [];

    public function __construct(private readonly HookHourLog $hours) {}

    /**
     * Notes how long the agent waited for the response to the call its driver sent.
     *
     * @param  string  $actorId
     * @param  string  $driver  the key of the driver
     * @param  ObservedHookCall  $observed
     * @param  HookWait  $wait
     */
    public function note(string $actorId, string $driver, ObservedHookCall $observed, HookWait $wait): void
    {
        $cameAt = $wait->cameAt / 1000;

        $this->timings[] = new HookTiming(
            actorId: $actorId,
            driver: $driver,
            hookType: $observed->call->event,
            toolType: $observed->call->toolType->value,
            isRefused: $observed->response->decision->isRefusal(),
            isSpoken: $observed->response->context->isDefined(),
            cameAt: $cameAt,
            repliedAt: $cameAt + $wait->milliseconds / 1000,
            walkedMs: 0,
            recordedMs: 0,
            afterMs: 0,
            doorMs: new Some(0),
        );
    }

    /**
     * Adds all that was noted to the sums of the hours.
     */
    public function save(): void
    {
        $timings = $this->timings;

        $this->timings = [];

        foreach ($timings as $timing) {
            $this->hours->add($timing);
        }
    }
}
