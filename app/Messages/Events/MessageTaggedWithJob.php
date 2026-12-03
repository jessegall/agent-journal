<?php

declare(strict_types=1);

namespace App\Messages\Events;

/**
 * A message was tagged with the delegated job it belongs to.
 */
final readonly class MessageTaggedWithJob implements MessageEvent
{
    public function __construct(public string $messageId, public string $jobId) {}
}
