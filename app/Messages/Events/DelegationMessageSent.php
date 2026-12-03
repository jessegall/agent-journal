<?php

declare(strict_types=1);

namespace App\Messages\Events;

use App\Actors\ActorReference;
use App\Http\Navigation\Contracts\AgentActivityUpdate;

/**
 * A message of a delegated job was sent into the pair's inbox: a brief, progress or the report. It asks no ordinary
 * attention; the job's own states carry it to the parent and the child.
 */
final readonly class DelegationMessageSent implements AgentActivityUpdate, MessageEvent
{
    public function __construct(
        public string $messageId,
        public string $inboxId,
        public string $jobId,
        public string|null $targetMessageId,
        public ActorReference $sender,
    ) {}
}
