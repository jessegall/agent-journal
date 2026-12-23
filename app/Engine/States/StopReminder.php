<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\States\Contracts\WalkEffect;
use Override;

/**
 * Work an agent has left when it wants to stop. It refuses the stop, and the walk still asks the states below that remind
 * at a stop too, so the agent reads all its reminders in one refusal. Of one topic only the first counts.
 */
final readonly class StopReminder implements WalkEffect
{
    /**
     * @param  string  $topic  what it is about, such as memory
     * @param  string  $text
     */
    public function __construct(public string $topic, public string $text) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(WalkResult $result, StateReceiver $receiver): void
    {
        $result->addStopReminder($this);
    }
}
