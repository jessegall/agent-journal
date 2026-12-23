<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\HookCall;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Contracts\RemindsAtStop;
use App\Engine\States\Enums\HookType;
use App\Engine\States\StopReminder;

/**
 * A test state that reminds of its topic at every stop.
 */
#[State(Actor::class, 'boxes.reminder')]
final class BoxReminderState extends ActorState implements RemindsAtStop
{
    public string $topic = '';

    public string $text = '';

    /**
     * The state that reminds of the topic with the text.
     */
    public static function reminding(string $topic, string $text): self
    {
        $state = new self();

        $state->topic = $topic;
        $state->text = $text;

        return $state;
    }

    // ----------[ Hooks ]----------

    /**
     * @param  HookCall  $call
     * @return list<StopReminder>
     */
    #[Hook(HookType::StopRequested)]
    public function onStopRequested(HookCall $call): array
    {
        return [new StopReminder($this->topic, $this->text)];
    }
}
