<?php

declare(strict_types=1);

namespace App\Messages\Commands\RecordReplyDelivery;

use App\Actors\ActorReference;
use App\Messages\MessageCommand;

/**
 * Records delivery after the reader's reply frame has been accepted.
 *
 * @extends MessageCommand<null>
 *
 * @deprecated
 */
final readonly class RecordReplyDeliveryCommand extends MessageCommand
{
    public function __construct(
        public string $inboxId,
        public string $messageId,
        public ActorReference $reader,
    ) {}
}
