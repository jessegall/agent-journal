<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\States\Contracts\WalkEffect;
use Override;

/**
 * Work an agent has left when it wants to stop, which refuses that stop. The states below that remind at a stop get it too,
 * so the agent reads the first reminder of each topic in one refusal.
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
