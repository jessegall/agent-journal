<?php

declare(strict_types=1);

namespace Tests\Fixtures\Communication;

use App\Messages\Events\MessageSent;
use Tests\Deprecated\Support\Exceptions\SimulatedFailure;

/**
 * A listener whose own store is down, so it fails on every message sent.
 */
final class FailingMessageListener
{
    public function handle(MessageSent $sent): void
    {
        throw SimulatedFailure::of("The store is down while receiving {$sent->messageId}.");
    }
}
