<?php

declare(strict_types=1);

namespace App\Messages\Commands\RecordReplyDelivery;

use App\Actors\ActorReference;
use App\Bus\Command;

/**
 * Records delivery after the reader's reply frame has been accepted.
 *
 * @extends Command<null>
 */
final readonly class RecordReplyDeliveryCommand extends Command
{
    public function __construct(
        public string $messageId,
        public ActorReference $reader,
    ) {}
}
