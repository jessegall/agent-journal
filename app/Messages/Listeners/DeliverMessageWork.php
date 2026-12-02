<?php

declare(strict_types=1);

namespace App\Messages\Listeners;

use App\Bus\Contracts\Events\Listener;
use App\Messages\Contracts\MessageWorkGranted;
use App\Messages\GrantedWorkDelivery;

/**
 * Once a grant of a message's work commits, its reader gets the answering state, once; apart from the reading state,
 * which may have finished by then.
 */
final readonly class DeliverMessageWork implements Listener
{
    public function __construct(private GrantedWorkDelivery $delivery) {}

    public function handle(MessageWorkGranted $granted): void
    {
        $this->delivery->deliver($granted->messageId, $granted->reader);
    }
}
