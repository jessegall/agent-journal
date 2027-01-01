<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\RecordReference;

/**
 * A child agent answered its brief with a record, so it owes its parent no words about it.
 */
final readonly class BriefCompleted implements BusMessage
{
    /**
     * @param  string  $childActorId
     * @param  string  $parentActorId
     * @param  string  $inboxId  the chat of the work
     * @param  string  $messageId  the brief
     * @param  RecordReference  $record
     */
    public function __construct(
        public string $childActorId,
        public string $parentActorId,
        public string $inboxId,
        public string $messageId,
        public RecordReference $record,
    ) {}
}
