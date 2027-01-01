<?php

declare(strict_types=1);

namespace Domain\Demos\Http\Resolvers;

use App\Http\Enums\StateTone;
use Domain\Demos\Enums\DemoState;
use Domain\Demos\Http\Data\DemoShowData;
use Domain\Demos\Http\Requests\DemoShowRequest;

/**
 * The state of the demo of the request's page.
 */
final readonly class DemoShowReader
{
    public function __construct(private DemoShowRequest $request) {}

    /**
     * The state with its words and colour.
     */
    public function read(): DemoShowData
    {
        $state = $this->request->demo()->state;

        $tone = match ($state) {
            DemoState::Running => StateTone::Good,
            DemoState::Starting => StateTone::Busy,
            DemoState::Failed => StateTone::Danger,
            default => StateTone::Quiet,
        };

        return new DemoShowData($state, __("demos.states.{$state->value}"), $tone);
    }
}
