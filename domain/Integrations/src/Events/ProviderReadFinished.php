<?php

declare(strict_types=1);

namespace Domain\Integrations\Events;

/**
 * A read at the service of an account ended, with what it gave or with a failure.
 */
final readonly class ProviderReadFinished implements ProviderReadEvent
{
    public function __construct(public string $accountId) {}
}
