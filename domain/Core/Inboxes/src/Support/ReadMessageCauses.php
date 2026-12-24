<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CauseSource;
use App\Engine\Sessions\Contracts\DriverRunStore;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;
use Override;

/**
 * What led to the messages an agent read in its turn led to its work too.
 */
final readonly class ReadMessageCauses implements CauseSource
{
    public function __construct(private DriverRunStore $runs) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function causesInRun(Actor $actor, string $runId): array
    {
        $causes = [];
        $read = Message::queryUnder(Inbox::query())->causedAndReadSince($actor, $this->runs->startOfTurn($runId));

        foreach ($read->oldestFirst()->get() as $message) {
            array_push($causes, ...$message->chain);
        }

        return $causes;
    }
}
