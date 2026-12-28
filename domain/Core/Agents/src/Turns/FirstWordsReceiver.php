<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Turns;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\TurnTextReceiver;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Dto\TurnTextPiece;
use Override;

/**
 * Ends the start of an agent at the first words of its turn.
 */
final class FirstWordsReceiver implements TurnTextReceiver
{
    /**
     * Whether the turn has words already; each turn has a receiver of its own.
     */
    private bool $hasWords = false;

    public function __construct(private readonly StartRecorder $starts) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function receive(RunOrigin $origin, TurnTextPiece $piece): void
    {
        if ($this->hasWords) {
            return;
        }

        $this->hasWords = true;

        $this->starts->finishAll($origin->actorId);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function forget(RunOrigin $origin, Option $openSince = new None()): void {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function withdraw(RunOrigin $origin): void {}
}
