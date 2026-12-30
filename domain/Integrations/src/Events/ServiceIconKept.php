<?php

declare(strict_types=1);

namespace Domain\Integrations\Events;

/**
 * The icon of a host was found, or is another one now.
 */
final readonly class ServiceIconKept implements ServiceIconEvent
{
    public function __construct(public string $iconId, public string $host) {}
}
