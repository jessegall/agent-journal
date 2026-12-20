<?php

declare(strict_types=1);

namespace Domain\Secrets\Events;

/**
 * A secret was saved.
 */
final readonly class SecretCreated implements SecretEvent
{
    public function __construct(public string $secretId, public string $actorId) {}
}
