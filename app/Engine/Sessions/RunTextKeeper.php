<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Drivers\Enums\DriverTextType;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\RunTextLog;
use App\Engine\Sessions\Contracts\TurnTextReceiver;
use App\Engine\Sessions\Data\RunTextPieceData;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Dto\TurnTextPiece;
use Override;

/**
 * Keeps what the agent replies in a turn the journal runs itself in the log of its run, so the hook of the next tool,
 * which another process handles, can write it as a message.
 */
final readonly class RunTextKeeper implements TurnTextReceiver
{
    public function __construct(private RunTextLog $texts) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function receive(RunOrigin $origin, TurnTextPiece $piece): void
    {
        if ($piece->type->isNot(DriverTextType::Reply)) {
            return;
        }

        $index = $piece->position - 1;
        $startedAt = Option::when($index === 0, $piece->startedAt->toIso8601ZuluString('microsecond'));

        $this->texts->keep($origin, RunTextPieceData::new($piece->textId(), $index, $piece->words, $startedAt));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function forget(RunOrigin $origin, Option $openSince = new None()): void
    {
        $this->texts->clear($origin);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function withdraw(RunOrigin $origin): void {}
}
