<?php

declare(strict_types=1);

namespace Domain\Demos\Http\Resolvers;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Demos\Contracts\DemoRunContract;
use Domain\Demos\Enums\DemoState;
use Domain\Demos\Enums\DemoStopReason;
use Domain\Demos\Http\Data\DemoLaunchData;
use Domain\Demos\Http\Requests\DemoOpenPageRequest;

/**
 * Where the demo of the request's page stands.
 */
final readonly class DemoLaunchReader
{
    public function __construct(private DemoOpenPageRequest $request) {}

    /**
     * The demo's state, its step and why it stands still.
     */
    public function read(): DemoLaunchData
    {
        $demo = $this->request->demo();

        return new DemoLaunchData($demo->state, $demo->step, $this->reasonOf($demo), $this->sleeps($demo));
    }

    /**
     * Whether a visit may wake it: it was never started, or fell asleep or made room by itself.
     */
    private function sleeps(DemoRunContract $demo): bool
    {
        if ($demo->state->is(DemoState::Made)) {
            return true;
        }

        return $demo->state->is(DemoState::Stopped)
            && $demo->stopReason->filter(static fn (DemoStopReason $reason): bool => $reason->is(DemoStopReason::Quiet)
                || $reason->is(DemoStopReason::LowMemory))->isDefined();
    }

    /**
     * @param  DemoRunContract  $demo
     * @return Option<string>
     */
    private function reasonOf(DemoRunContract $demo): Option
    {
        foreach ($demo->failure as $failure) {
            return new Some(__("demos.failures.{$failure->value}"));
        }

        return $demo->stopReason
            ->filter(static fn (DemoStopReason $reason): bool => $reason->is(DemoStopReason::LowMemory))
            ->map(static fn (): string => __('demos.open.low_memory'));
    }
}
