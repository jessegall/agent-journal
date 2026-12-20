<?php

declare(strict_types=1);

namespace Domain\Secrets\Events;

/**
 * A secret got another value.
 */
final readonly class SecretReplaced implements SecretEvent
{
    public function __construct(public string $secretId, public string $actorId) {}
}
