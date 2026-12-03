<?php

declare(strict_types=1);

namespace App\Samples;

/**
 * Values typed by a status enum, which the status-named-state rule finds when their name ends in state, beside the
 * same values named status and a state that is no status, which it passes.
 */
final class StatusNamedStateSamples
{
    public function __construct(
        // @sin StatusNamedStateDetector
        public SampleStatus $previousState,
        // @righteous StatusNamedStateDetector
        public SampleStatus $previousStatus,
        // @righteous StatusNamedStateDetector
        public SampleState $currentState,
    ) {}

    public function move(
        // @sin StatusNamedStateDetector
        SampleStatus $toState,
        // @righteous StatusNamedStateDetector
        SampleStatus $toStatus,
    ): void {}
}

enum SampleStatus: string
{
    case Open = 'open';
}

enum SampleState: string
{
    case Open = 'open';
}
